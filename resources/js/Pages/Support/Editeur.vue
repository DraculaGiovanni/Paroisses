<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref, shallowRef } from 'vue';
import { Head } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Button from '@/Components/UI/Button.vue';
import Modal from '@/Components/UI/Modal.vue';
import ConfirmDialog from '@/Components/UI/ConfirmDialog.vue';
import Textarea from '@/Components/UI/Textarea.vue';
import ArbreCode from '@/Components/Support/ArbreCode.vue';
import { chargerMonaco } from '@/Composables/useMonaco';

const props = defineProps({
  taille_max: { type: Number, required: true },
  github_actif: { type: Boolean, required: true },
  non_synchronisees: { type: Number, default: 0 },
  verification_urls: { type: Array, default: () => ['/up', '/'] },
});

const conteneur = ref(null);
const conteneurDiff = ref(null);
const monaco = shallowRef(null);
const editeur = shallowRef(null);
const editeurDiff = shallowRef(null);
const modeles = new Map();

const erreurChargement = ref('');
const chargementMonaco = ref(true);
const confirmationFermeture = ref(false);
const aFermer = ref(null);
const confirmationRestauration = ref(false);
const aRestaurer = ref(null);
const onglets = ref([]);
const actif = ref(null);
const tiroirOuvert = ref(false);
const petitEcran = ref(false);

const recherche = reactive({ q: '', type: 'nom', resultats: null, chargement: false });
const syntaxe = ref(null);
const versions = ref([]);
const nonSynchronisees = ref(props.non_synchronisees);
const info = ref('');

const modaleEnregistrer = ref(false);
const message = ref('');
const erreurEnregistrement = ref('');
const reauthRequise = ref(false);
const enCours = ref(false);

const modaleDiff = ref(false);
const versionComparee = ref(null);

const verification = reactive({ actif: false, secondes: 0, etat: '', erreur: false, versionPrecedente: null });
let minuteur = null;

const ongletActif = computed(() => onglets.value.find((o) => o.chemin === actif.value) ?? null);
// Sans Monaco (réseau coupé, bloqueur de contenu) : zone de texte simple, pour pouvoir écrire quand même.
const modeSimple = computed(() => monaco.value === null && !chargementMonaco.value);
const valeurDe = (chemin) => modeles.get(chemin)?.getValue() ?? onglets.value.find((o) => o.chemin === chemin)?.valeur ?? '';
const peutEcrire = (onglet) => Boolean(onglet) && !petitEcran.value && (onglet.niveau === 'A' || (onglet.niveau === 'B' && props.github_actif));

const modifiable = computed(() => ongletActif.value?.niveau === 'A' && !petitEcran.value);
const proposable = computed(() => ongletActif.value?.niveau === 'B' && !petitEcran.value && props.github_actif);
const aDesModifications = computed(() => onglets.value.some((o) => o.sale));

function mesurerEcran() {
  petitEcran.value = window.matchMedia('(max-width: 767px)').matches;
  editeur.value?.updateOptions({ readOnly: !peutEcrire(ongletActif.value) });
}

function avantDeQuitter(evenement) {
  if (aDesModifications.value) {
    evenement.preventDefault();
    evenement.returnValue = '';
  }
}

onMounted(async () => {
  mesurerEcran();
  window.addEventListener('resize', mesurerEcran);
  window.addEventListener('beforeunload', avantDeQuitter);
  window.addEventListener('keydown', raccourcis);

  try {
    monaco.value = await chargerMonaco();
    await nextTick();
    editeur.value = monaco.value.editor.create(conteneur.value, {
      automaticLayout: true,
      minimap: { enabled: false },
      fontSize: 14,
      scrollBeyondLastLine: false,
      readOnly: true,
      theme: document.documentElement.classList.contains('dark') ? 'vs-dark' : 'vs',
      ariaLabel: 'Éditeur de code',
    });
  } catch (e) {
    erreurChargement.value = `${e?.message || 'Monaco n’a pas pu être chargé.'} Une zone de texte simple est utilisée à la place.`;
  } finally {
    chargementMonaco.value = false;
  }
});

onBeforeUnmount(() => {
  window.removeEventListener('resize', mesurerEcran);
  window.removeEventListener('beforeunload', avantDeQuitter);
  window.removeEventListener('keydown', raccourcis);
  clearInterval(minuteur);
  editeurDiff.value?.dispose();
  modeles.forEach((modele) => modele.dispose());
  editeur.value?.dispose();
});

function raccourcis(evenement) {
  if ((evenement.ctrlKey || evenement.metaKey) && evenement.key.toLowerCase() === 's') {
    evenement.preventDefault();
    demanderEnregistrement();
  }
}

async function appel(methode, url, donnees = null, params = null) {
  try {
    const { data } = await window.axios({ method: methode, url, data: donnees, params });

    return { ok: true, data };
  } catch (e) {
    return { ok: false, status: e.response?.status, data: e.response?.data ?? {} };
  }
}

async function ouvrir(element) {
  const existant = onglets.value.find((o) => o.chemin === element.chemin);
  tiroirOuvert.value = false;

  if (existant) {
    return activer(existant.chemin);
  }

  if (element.niveau === 'C') {
    info.value = 'Ce fichier est protégé : il ne peut être ni lu ni modifié en ligne.';

    return;
  }

  const reponse = await appel('get', route('support.code.fichier'), null, { chemin: element.chemin });

  if (!reponse.ok) {
    info.value = reponse.data.message ?? 'Ouverture impossible.';

    return;
  }

  const fichier = reponse.data;
  const onglet = reactive({ chemin: fichier.chemin, original: fichier.contenu, valeur: fichier.contenu, hash: fichier.hash, niveau: fichier.niveau, sale: false });

  if (monaco.value) {
    const modele = monaco.value.editor.createModel(fichier.contenu, fichier.langage);
    modeles.set(fichier.chemin, modele);
    modele.onDidChangeContent(() => { onglet.sale = modele.getValue() !== onglet.original; });
  }

  onglets.value.push(onglet);
  activer(fichier.chemin);
}

function activer(chemin) {
  actif.value = chemin;
  syntaxe.value = null;
  info.value = '';
  const onglet = onglets.value.find((o) => o.chemin === chemin);

  if (editeur.value) {
    editeur.value.setModel(modeles.get(chemin));
    editeur.value.updateOptions({ readOnly: !peutEcrire(onglet) });
  }

  chargerVersions();
}

function fermer(chemin) {
  const onglet = onglets.value.find((o) => o.chemin === chemin);

  if (onglet?.sale && aFermer.value !== chemin) {
    aFermer.value = chemin;
    confirmationFermeture.value = true;

    return;
  }

  aFermer.value = null;
  modeles.get(chemin)?.dispose();
  modeles.delete(chemin);
  onglets.value = onglets.value.filter((o) => o.chemin !== chemin);

  if (actif.value === chemin) {
    const suivant = onglets.value.at(-1);
    actif.value = null;
    editeur.value?.setModel(null);
    versions.value = [];

    if (suivant) {
      activer(suivant.chemin);
    }
  }
}

async function chercher() {
  recherche.chargement = true;
  const reponse = await appel('get', route('support.code.recherche'), null, { q: recherche.q, type: recherche.type });
  recherche.chargement = false;
  recherche.resultats = reponse.ok ? reponse.data.resultats : [];
}

async function verifierSyntaxe() {
  if (!ongletActif.value) {
    return;
  }

  const reponse = await appel('post', route('support.code.verifier'), { chemin: actif.value, code: valeurDe(actif.value) });
  syntaxe.value = reponse.ok ? reponse.data : { valide: false, message: reponse.data.message ?? 'Vérification impossible.', ligne: null };

  if (syntaxe.value.ligne) {
    editeur.value?.revealLineInCenter(syntaxe.value.ligne);
  }
}

async function demanderEnregistrement() {
  if (!ongletActif.value?.sale || !(modifiable.value || proposable.value)) {
    return;
  }

  await verifierSyntaxe();

  if (syntaxe.value && !syntaxe.value.valide) {
    return;
  }

  message.value = '';
  erreurEnregistrement.value = '';
  reauthRequise.value = false;
  modaleEnregistrer.value = true;
}

async function envoyer() {
  const onglet = ongletActif.value;
  enCours.value = true;
  erreurEnregistrement.value = '';
  reauthRequise.value = false;

  const code = valeurDe(onglet.chemin);
  const charge = { chemin: onglet.chemin, code, hash_avant: onglet.hash, message: message.value };
  const reponse = onglet.niveau === 'B'
    ? await appel('post', route('support.code.proposer'), charge)
    : await appel('put', route('support.code.enregistrer'), charge);

  enCours.value = false;

  if (!reponse.ok) {
    if (reponse.data.reauth_requise) {
      reauthRequise.value = true;
    }
    erreurEnregistrement.value = reponse.data.errors?.message?.[0] ?? reponse.data.message ?? 'Enregistrement impossible.';

    if (reponse.data.ligne) {
      editeur.value?.revealLineInCenter(reponse.data.ligne);
    }

    return;
  }

  modaleEnregistrer.value = false;

  if (onglet.niveau === 'B') {
    info.value = reponse.data.message;

    return;
  }

  onglet.original = code;
  onglet.valeur = code;
  onglet.hash = reponse.data.hash;
  onglet.sale = false;
  nonSynchronisees.value = reponse.data.non_synchronisees;
  await chargerVersions();
  surveillerSite(reponse.data.verification, reponse.data.version.id);
}

async function chargerVersions() {
  if (!actif.value) {
    return;
  }

  const reponse = await appel('get', route('support.code.versions'), null, { chemin: actif.value });
  versions.value = reponse.ok ? reponse.data.versions : [];
}

async function comparer(version) {
  const reponse = await appel('get', route('support.code.version', version.id));

  if (!reponse.ok) {
    return;
  }

  versionComparee.value = reponse.data;
  modaleDiff.value = true;
  await nextTick();
  editeurDiff.value?.dispose();
  editeurDiff.value = monaco.value.editor.createDiffEditor(conteneurDiff.value, { automaticLayout: true, readOnly: true, renderSideBySide: false, theme: document.documentElement.classList.contains('dark') ? 'vs-dark' : 'vs' });
  const langage = modeles.get(actif.value)?.getLanguageId() ?? 'plaintext';
  editeurDiff.value.setModel({
    original: monaco.value.editor.createModel(reponse.data.contenu, langage),
    modified: monaco.value.editor.createModel(valeurDe(actif.value), langage),
  });
}

function demanderRestauration(version) {
  if (ongletActif.value?.sale) {
    info.value = 'Enregistrez ou annulez vos modifications avant de restaurer.';

    return;
  }

  aRestaurer.value = version;
  confirmationRestauration.value = true;
}

async function restaurer(version) {
  const onglet = ongletActif.value;

  if (!onglet || onglet.sale) {
    return;
  }

  const reponse = await appel('post', route('support.code.restaurer', version.id), { hash_avant: onglet.hash });

  if (!reponse.ok) {
    info.value = reponse.data.reauth_requise ? 'Confirmez votre code 2FA (nouvel onglet) puis recommencez.' : (reponse.data.message ?? 'Restauration impossible.');

    return;
  }

  const fichier = await appel('get', route('support.code.fichier'), null, { chemin: onglet.chemin });
  modeles.get(onglet.chemin)?.setValue(fichier.data.contenu);
  onglet.valeur = fichier.data.contenu;
  onglet.original = fichier.data.contenu;
  onglet.hash = fichier.data.hash;
  onglet.sale = false;
  nonSynchronisees.value = reponse.data.non_synchronisees;
  await chargerVersions();
  surveillerSite(reponse.data.verification, reponse.data.version.id);
}

async function reessayerGithub() {
  const reponse = await appel('post', route('support.code.github.reessayer'));

  if (reponse.ok) {
    nonSynchronisees.value = reponse.data.non_synchronisees;
    await chargerVersions();
  } else {
    info.value = reponse.data.reauth_requise ? 'Confirmez votre code 2FA (nouvel onglet) puis réessayez.' : (reponse.data.message ?? 'Synchronisation impossible.');
  }
}

// Après un enregistrement : /up puis / pendant 30 secondes ; une erreur 5xx propose de restaurer.
function surveillerSite(urls, versionId) {
  clearInterval(minuteur);
  Object.assign(verification, { actif: true, secondes: 30, etat: 'Vérification du site…', erreur: false, versionPrecedente: versions.value.find((v) => v.id < versionId) ?? null });

  const controler = async () => {
    for (const url of urls) {
      try {
        const reponse = await fetch(url, { cache: 'no-store', credentials: 'same-origin' });

        if (reponse.status >= 500) {
          verification.erreur = true;
          verification.etat = `Le site répond avec une erreur ${reponse.status} (${url}).`;
          clearInterval(minuteur);

          return;
        }
      } catch {
        verification.erreur = true;
        verification.etat = 'Le site ne répond pas.';
        clearInterval(minuteur);

        return;
      }
    }

    verification.etat = 'Le site répond normalement.';
  };

  controler();
  minuteur = setInterval(() => {
    verification.secondes -= 1;
    if (verification.secondes % 5 === 0 && !verification.erreur) {
      controler();
    }
    if (verification.secondes <= 0) {
      clearInterval(minuteur);
      verification.actif = verification.erreur;
    }
  }, 1000);
}

const ecarts = ref(null);

async function verifierEcarts() {
  const reponse = await appel('get', route('support.code.ecarts'));
  ecarts.value = reponse.ok ? reponse.data.ecarts : [];
  info.value = reponse.ok ? '' : (reponse.data.message ?? 'Comparaison impossible.');
}

const urlDeuxFacteurs = computed(() => route('support.2fa.verifier', { retour: '/support/editeur' }));
</script>

<template>
  <Head title="Éditeur de code" />

  <AdminLayout>
    <PageHeader eyebrow="Assistance" title="Éditeur de code" description="Chaque enregistrement est visible tout de suite en production, versionné, journalisé et envoyé à GitHub.">
      <template #actions>
        <Button v-if="github_actif" variant="secondary" size="sm" @click="verifierEcarts">Écarts avec GitHub</Button>
        <Button variant="secondary" size="sm" class="md:hidden" @click="tiroirOuvert = !tiroirOuvert">Fichiers</Button>
      </template>
    </PageHeader>

    <p v-if="petitEcran" class="mb-3 rounded-xl bg-amber-100 px-4 py-2 text-sm text-amber-900 dark:bg-amber-900/30 dark:text-amber-100" role="status">Utilisez un ordinateur pour modifier : sur petit écran, l’éditeur est en lecture seule.</p>
    <p v-if="erreurChargement" class="mb-3 rounded-xl bg-red-50 px-4 py-2 text-sm text-red-800 dark:bg-red-900/20 dark:text-red-200" role="alert">{{ erreurChargement }}</p>

    <div v-if="github_actif && nonSynchronisees > 0" class="mb-3 flex flex-wrap items-center justify-between gap-3 rounded-xl bg-red-600 px-4 py-2 text-sm font-semibold text-white" role="alert">
      <span>Non synchronisé avec GitHub : sera écrasé au prochain déploiement ({{ nonSynchronisees }} version{{ nonSynchronisees > 1 ? 's' : '' }}).</span>
      <button type="button" class="min-h-9 rounded-lg bg-white px-3 text-red-700" @click="reessayerGithub">Réessayer</button>
    </div>
    <p v-else-if="!github_actif" class="mb-3 rounded-xl bg-amber-100 px-4 py-2 text-sm text-amber-900 dark:bg-amber-900/30 dark:text-amber-100">GitHub n’est pas configuré sur ce serveur : les corrections en ligne seront écrasées au prochain déploiement tant qu’elles ne sont pas reportées dans le dépôt.</p>

    <div v-if="ecarts" class="mb-3 rounded-xl border border-cream-300 bg-white p-3 text-sm dark:border-gray-700 dark:bg-gray-900">
      <p class="font-semibold text-gray-900 dark:text-white">Écarts entre le serveur et la branche principale de GitHub</p>
      <p v-if="!ecarts.length" class="text-gray-700 dark:text-gray-300">Aucun fichier modifié en ligne.</p>
      <ul class="mt-1 space-y-0.5">
        <li v-for="ecart in ecarts" :key="ecart.chemin" class="flex justify-between gap-3">
          <span class="min-w-0 truncate text-gray-900 dark:text-gray-100">{{ ecart.chemin }}</span>
          <span :class="ecart.etat === 'identique' ? 'text-green-700 dark:text-green-300' : 'text-red-700 dark:text-red-300'">{{ { identique: 'identique', different: 'diffère (sera écrasé au déploiement)', absent: 'absent de GitHub', inconnu: 'inconnu' }[ecart.etat] }}</span>
        </li>
      </ul>
    </div>

    <div v-if="verification.actif" class="mb-3 rounded-xl px-4 py-2 text-sm font-semibold" :class="verification.erreur ? 'bg-red-600 text-white' : 'bg-green-100 text-green-900 dark:bg-green-900/30 dark:text-green-100'" role="status">
      {{ verification.etat }}
      <span v-if="!verification.erreur"> ({{ verification.secondes }} s)</span>
      <button v-if="verification.erreur && verification.versionPrecedente" type="button" class="ml-3 min-h-9 rounded-lg bg-white px-3 text-red-700" @click="restaurer(verification.versionPrecedente)">Restaurer la version précédente</button>
    </div>

    <div class="grid gap-3 md:grid-cols-[16rem_1fr] xl:grid-cols-[16rem_1fr_18rem]">
      <aside :class="[tiroirOuvert ? 'block' : 'hidden md:block', 'max-h-[75vh] overflow-y-auto rounded-2xl border border-cream-300 bg-white p-2 dark:border-gray-700 dark:bg-gray-900']" aria-label="Fichiers">
        <form class="mb-2 space-y-1" @submit.prevent="chercher">
          <label class="sr-only" for="recherche-code">Rechercher</label>
          <input id="recherche-code" v-model="recherche.q" type="search" placeholder="Rechercher…" minlength="2" maxlength="80" class="min-h-10 w-full rounded-lg border border-cream-300 bg-white px-2 text-sm dark:border-gray-700 dark:bg-gray-950">
          <div class="flex gap-1">
            <select v-model="recherche.type" aria-label="Type de recherche" class="min-h-10 flex-1 rounded-lg border border-cream-300 bg-white px-2 text-sm dark:border-gray-700 dark:bg-gray-950">
              <option value="nom">Nom du fichier</option>
              <option value="contenu">Contenu</option>
            </select>
            <Button type="submit" variant="secondary" size="sm" :loading="recherche.chargement">Chercher</Button>
          </div>
        </form>
        <ul v-if="recherche.resultats" class="mb-2 border-b border-cream-300 pb-2 text-sm dark:border-gray-700">
          <li v-if="recherche.resultats.length === 0" class="px-2 py-1 text-gray-700 dark:text-gray-300">Aucun résultat.</li>
          <li v-for="resultat in recherche.resultats" :key="resultat.chemin + resultat.ligne">
            <button type="button" class="min-h-9 w-full rounded-lg px-2 text-left hover:bg-cream-100 dark:hover:bg-gray-800" @click="ouvrir({ chemin: resultat.chemin })">
              <span class="block truncate font-medium text-gray-900 dark:text-gray-100">{{ resultat.chemin }}</span>
              <span v-if="resultat.extrait" class="block truncate text-xs text-gray-700 dark:text-gray-300">{{ resultat.ligne }} : {{ resultat.extrait }}</span>
            </button>
          </li>
        </ul>
        <ArbreCode @ouvrir="ouvrir" />
      </aside>

      <section class="min-w-0" aria-label="Éditeur">
        <div class="flex flex-wrap items-center gap-2 rounded-t-2xl border border-b-0 border-cream-300 bg-cream-100 px-2 py-1 dark:border-gray-700 dark:bg-gray-800" role="tablist">
          <div v-for="onglet in onglets" :key="onglet.chemin" class="flex items-center rounded-lg" :class="onglet.chemin === actif ? 'bg-white dark:bg-gray-900' : ''">
            <button type="button" role="tab" :aria-selected="onglet.chemin === actif" class="min-h-9 max-w-48 truncate px-2 text-sm text-gray-900 dark:text-gray-100" @click="activer(onglet.chemin)">{{ onglet.chemin.split('/').pop() }}<span v-if="onglet.sale" aria-label="modifié"> •</span></button>
            <button type="button" class="min-h-9 px-1.5 text-gray-700 dark:text-gray-300" :aria-label="`Fermer ${onglet.chemin}`" @click="fermer(onglet.chemin)">×</button>
          </div>
          <span v-if="!onglets.length" class="px-2 text-sm text-gray-700 dark:text-gray-300">Ouvrez un fichier dans l’arborescence.</span>
        </div>

        <div v-if="ongletActif" class="flex flex-wrap items-center gap-2 border border-b-0 border-cream-300 bg-white px-2 py-2 dark:border-gray-700 dark:bg-gray-900">
          <span class="min-w-0 flex-1 truncate text-xs text-gray-700 dark:text-gray-300">{{ ongletActif.chemin }} · niveau {{ ongletActif.niveau }}</span>
          <Button variant="secondary" size="sm" @click="verifierSyntaxe">Vérifier la syntaxe</Button>
          <Button v-if="modifiable" variant="primary" size="sm" :disabled="!ongletActif.sale" @click="demanderEnregistrement">Enregistrer (Ctrl+S)</Button>
          <Button v-else-if="proposable" variant="gold" size="sm" :disabled="!ongletActif.sale" @click="demanderEnregistrement">Proposer une correction (GitHub)</Button>
        </div>
        <p v-if="ongletActif?.niveau === 'L'" class="border border-b-0 border-cream-300 bg-sky-50 px-3 py-1.5 text-xs text-sky-900 dark:border-gray-700 dark:bg-sky-900/20 dark:text-sky-100">Lecture seule : ce fichier protège l’accès ou la structure du site. Il se modifie uniquement dans le dépôt GitHub.</p>
        <p v-if="ongletActif?.niveau === 'B'" class="border border-b-0 border-cream-300 bg-amber-50 px-3 py-1.5 text-xs text-amber-900 dark:border-gray-700 dark:bg-amber-900/20 dark:text-amber-100">Fichier du front : rien n’est écrit sur le serveur. La correction part sur GitHub et sera en ligne après le déploiement GitHub Actions.</p>
        <p v-if="syntaxe" class="border border-b-0 px-3 py-1.5 text-xs font-semibold" :class="syntaxe.valide ? 'border-green-300 bg-green-50 text-green-900' : 'border-red-300 bg-red-50 text-red-900'" role="status">{{ syntaxe.valide ? 'Syntaxe valide.' : syntaxe.message }}</p>
        <p v-if="info" class="border border-b-0 border-cream-300 bg-cream-50 px-3 py-1.5 text-xs text-gray-900 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100" role="status">{{ info }}</p>

        <div class="relative">
          <div v-show="!modeSimple" ref="conteneur" class="h-[60vh] rounded-b-2xl border border-cream-300 dark:border-gray-700"></div>
          <textarea
            v-if="modeSimple && ongletActif"
            v-model="ongletActif.valeur"
            class="h-[60vh] w-full resize-none rounded-b-2xl border border-cream-300 bg-white p-3 font-mono text-sm text-gray-900 dark:border-gray-700 dark:bg-gray-950 dark:text-gray-100"
            spellcheck="false"
            aria-label="Contenu du fichier"
            :readonly="!peutEcrire(ongletActif)"
            @input="ongletActif.sale = ongletActif.valeur !== ongletActif.original"
          ></textarea>
          <div v-if="chargementMonaco || !ongletActif" class="pointer-events-none absolute inset-0 flex items-center justify-center rounded-b-2xl bg-white/80 px-6 text-center text-sm text-gray-700 dark:bg-gray-950/80 dark:text-gray-300">
            {{ chargementMonaco ? 'Chargement de l’éditeur…' : 'Choisissez un fichier dans l’arborescence à gauche (les fichiers marqués A sont modifiables).' }}
          </div>
        </div>
      </section>

      <aside class="max-h-[75vh] overflow-y-auto rounded-2xl border border-cream-300 bg-white p-3 md:col-span-2 xl:col-span-1 dark:border-gray-700 dark:bg-gray-900" aria-label="Versions">
        <h3 class="font-display text-lg text-gray-900 dark:text-white">Versions</h3>
        <p v-if="!versions.length" class="mt-2 text-sm text-gray-700 dark:text-gray-300">Aucune version enregistrée pour ce fichier.</p>
        <ul class="mt-2 space-y-2">
          <li v-for="version in versions" :key="version.id" class="rounded-xl border border-cream-300 p-2 text-sm dark:border-gray-700">
            <p class="font-medium text-gray-900 dark:text-white">{{ version.message }}</p>
            <p class="text-xs text-gray-700 dark:text-gray-300">{{ version.date }} · {{ version.auteur ?? 'système' }}</p>
            <p v-if="github_actif && version.origine !== 'origine'" class="text-xs" :class="version.github_statut === 'synchronise' ? 'text-green-700 dark:text-green-300' : (version.github_statut === 'echec' ? 'text-red-700 dark:text-red-300' : 'text-amber-700 dark:text-amber-300')">GitHub : {{ version.github_statut === 'synchronise' ? 'synchronisé' : (version.github_statut === 'echec' ? `échec (${version.github_message ?? ''})` : 'en attente') }}</p>
            <div class="mt-1 flex gap-2">
              <Button variant="ghost" size="sm" @click="comparer(version)">Comparer</Button>
              <Button v-if="modifiable" variant="ghost" size="sm" @click="demanderRestauration(version)">Restaurer</Button>
            </div>
          </li>
        </ul>
      </aside>
    </div>

    <ConfirmDialog
      :show="confirmationFermeture"
      title="Fermer sans enregistrer ?"
      message="Ce fichier a des modifications non enregistrées. Elles seront perdues."
      variant="danger"
      confirm-text="Fermer quand même"
      @confirm="confirmationFermeture = false; fermer(aFermer)"
      @cancel="confirmationFermeture = false; aFermer = null"
    />

    <ConfirmDialog
      :show="confirmationRestauration"
      title="Restaurer cette version ?"
      :message="aRestaurer ? `La version du ${aRestaurer.date} sera remise en ligne sous forme d’une nouvelle version.` : ''"
      confirm-text="Restaurer"
      @confirm="confirmationRestauration = false; restaurer(aRestaurer)"
      @cancel="confirmationRestauration = false"
    />

    <Modal v-model:show="modaleEnregistrer" :title="ongletActif?.niveau === 'B' ? 'Proposer la correction' : 'Enregistrer en production'" size="md">
      <form id="formulaire-enregistrer" class="space-y-3" @submit.prevent="envoyer">
        <p class="rounded-xl bg-amber-100 px-3 py-2 text-sm text-amber-900 dark:bg-amber-900/30 dark:text-amber-100">
          {{ ongletActif?.niveau === 'B' ? 'La correction sera proposée sur GitHub, sans toucher au serveur.' : 'Cette modification sera visible immédiatement en production.' }}
        </p>
        <Textarea v-model="message" label="Que changez-vous, et pourquoi ? (10 caractères au moins)" :rows="3" required />
        <p v-if="erreurEnregistrement" class="text-sm text-red-700 dark:text-red-300" role="alert">{{ erreurEnregistrement }}</p>
        <p v-if="reauthRequise" class="text-sm text-gray-900 dark:text-gray-100">
          <a :href="urlDeuxFacteurs" target="_blank" rel="noopener" class="font-semibold text-accent underline">Confirmer mon code 2FA (nouvel onglet)</a>, puis cliquez de nouveau sur Enregistrer. Vos modifications sont conservées.
        </p>
      </form>
      <template #footer>
        <Button variant="secondary" @click="modaleEnregistrer = false">Annuler</Button>
        <Button type="submit" form="formulaire-enregistrer" variant="primary" :loading="enCours">{{ ongletActif?.niveau === 'B' ? 'Proposer' : 'Enregistrer' }}</Button>
      </template>
    </Modal>

    <Modal v-model:show="modaleDiff" :title="versionComparee ? `Version du ${versionComparee.date} comparée au texte actuel` : 'Comparaison'" size="xl">
      <div ref="conteneurDiff" class="h-[60vh] w-full"></div>
    </Modal>
  </AdminLayout>
</template>
