<script setup>
import { computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Card from '@/Components/UI/Card.vue';
import Badge from '@/Components/UI/Badge.vue';
import StatCard from '@/Components/Admin/StatCard.vue';

const props = defineProps({
  activites: { type: Object, required: true },
  equipe: { type: Array, default: () => [] },
  stats: { type: Object, required: true },
  filtres: { type: Object, required: true },
  types: { type: Array, default: () => [] },
  periodes: { type: Array, default: () => [] },
  peut_voir_toutes_les_paroisses: { type: Boolean, default: false },
});

const TYPES = {
  Annonce: 'Annonces', Horaire: 'Horaires', IntentionMesse: 'Intentions', CouleurExceptionnelle: 'Liturgie',
  Paroisse: 'Paroisse', User: 'Équipe', Creneau: 'Créneaux', Indisponibilite: 'Indisponibilités',
  RendezVous: 'Rendez-vous', MessageCure: 'Messages au curé', TypeMesse: 'Types de messe',
};
const libelleType = (type) => TYPES[type] ?? type;

const GRAVITES = {
  creation: { classe: 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-200', icone: 'M12 4v16m8-8H4', nom: 'Création' },
  modification: { classe: 'bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-200', icone: 'M15.232 5.232l3.536 3.536M9 13l6.5-6.5a2.5 2.5 0 113.5 3.5L12.5 16.5 8 18l1-5z', nom: 'Modification' },
  suppression: { classe: 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-200', icone: 'M19 7l-1 12a2 2 0 01-2 2H8a2 2 0 01-2-2L5 7m5 4v6m4-6v6M9 7V4h6v3M4 7h16', nom: 'Suppression' },
  securite: { classe: 'bg-gold-100 text-gold-800 dark:bg-gold-500/20 dark:text-gold-200', icone: 'M12 3l8 3v6c0 4.5-3.2 8.3-8 9-4.8-.7-8-4.5-8-9V6l8-3z', nom: 'Sécurité' },
};

const optionsMembres = computed(() => props.equipe.map((m) => ({ value: m.id, label: m.name })));

const groupes = computed(() => {
  const parJour = new Map();
  for (const activite of props.activites.data) {
    if (!parJour.has(activite.jour)) parJour.set(activite.jour, []);
    parJour.get(activite.jour).push(activite);
  }
  return [...parJour].map(([jour, lignes]) => ({ jour, lignes }));
});

const libelleJour = (jour) => new Intl.DateTimeFormat('fr-FR', { timeZone: 'UTC', weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' })
  .format(new Date(`${jour}T12:00:00Z`));

function filtrer(changement) {
  const valeurs = { ...props.filtres, ...changement };
  Object.keys(valeurs).forEach((cle) => { if (valeurs[cle] === null || valeurs[cle] === '') delete valeurs[cle]; });
  router.get(route('admin.activites.index'), valeurs, { preserveScroll: true, preserveState: true });
}

const filtresActifs = computed(() => Boolean(props.filtres.membre || props.filtres.type || props.filtres.periode !== 'tout'));
const reinitialiser = () => router.get(route('admin.activites.index'));
const libelleRole = (role) => (role === 'admin' ? 'Administrateur' : 'Secrétariat');
const titre = computed(() => (props.peut_voir_toutes_les_paroisses ? 'Journal global' : 'Activité'));
</script>

<template>
  <Head :title="titre" />

  <AdminLayout>
    <PageHeader
      eyebrow="Suivi et sécurité"
      :title="titre"
      :description="peut_voir_toutes_les_paroisses
        ? 'Qui a fait quoi sur toutes les paroisses, et l’état des comptes de l’équipe.'
        : 'Qui a fait quoi dans votre paroisse, et l’état des comptes de votre équipe.'"
    />

    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4 sm:gap-5">
      <StatCard title="Membres de l'équipe" :value="stats.membres" icon="chart" color="spiritual" />
      <StatCard title="Comptes bannis" :value="stats.bannis" icon="document" color="gold" />
      <StatCard title="Actions aujourd'hui" :value="stats.actions_aujourdhui" icon="clock" color="green" />
      <StatCard title="Actions sur 7 jours" :value="stats.actions_7_jours" icon="clock" color="spiritual" />
    </div>

    <div class="mt-6 grid gap-5 sm:gap-6 xl:grid-cols-[minmax(0,1fr)_24rem]">
      <!-- Journal -->
      <Card padding="none" class="border-t-2 border-spiritual-600">
        <div class="space-y-3 border-b border-cream-200 px-5 py-4 dark:border-gray-700 sm:px-6">
          <h2 class="font-display text-xl text-gray-900 dark:text-white">Journal des actions</h2>

          <div class="flex flex-wrap items-end gap-3">
            <label class="text-sm font-medium text-gray-800 dark:text-gray-200">
              Membre
              <select class="mt-1 block min-h-11 rounded-xl border-cream-300 bg-white text-sm dark:border-gray-700 dark:bg-gray-900" :value="filtres.membre ?? ''" @change="filtrer({ membre: $event.target.value })">
                <option value="">Tous</option>
                <option v-for="option in optionsMembres" :key="option.value" :value="option.value">{{ option.label }}</option>
              </select>
            </label>
            <label class="text-sm font-medium text-gray-800 dark:text-gray-200">
              Type
              <select class="mt-1 block min-h-11 rounded-xl border-cream-300 bg-white text-sm dark:border-gray-700 dark:bg-gray-900" :value="filtres.type ?? ''" @change="filtrer({ type: $event.target.value })">
                <option value="">Tous</option>
                <option v-for="type in types" :key="type" :value="type">{{ libelleType(type) }}</option>
              </select>
            </label>
            <label class="text-sm font-medium text-gray-800 dark:text-gray-200">
              Période
              <select class="mt-1 block min-h-11 rounded-xl border-cream-300 bg-white text-sm dark:border-gray-700 dark:bg-gray-900" :value="filtres.periode" @change="filtrer({ periode: $event.target.value })">
                <option v-for="periode in periodes" :key="periode.value" :value="periode.value">{{ periode.label }}</option>
              </select>
            </label>
            <button v-if="filtresActifs" type="button" class="min-h-11 rounded-xl px-3 text-sm font-semibold text-accent underline" @click="reinitialiser">Effacer les filtres</button>
          </div>

          <ul class="flex flex-wrap gap-2 text-xs" aria-label="Légende">
            <li v-for="(gravite, cle) in GRAVITES" :key="cle" :class="['rounded-full px-2.5 py-1 font-medium', gravite.classe]">{{ gravite.nom }}</li>
          </ul>
        </div>

        <div v-if="groupes.length">
          <section v-for="groupe in groupes" :key="groupe.jour">
            <h3 class="sticky top-16 z-10 border-b border-cream-200 bg-cream-100 px-5 py-2 text-xs font-semibold uppercase tracking-wide text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 sm:px-6">
              {{ libelleJour(groupe.jour) }}
            </h3>
            <ul class="divide-y divide-cream-200 dark:divide-gray-700">
              <li v-for="activite in groupe.lignes" :key="activite.id" class="flex items-start gap-3 px-5 py-3.5 sm:px-6">
                <span :class="['mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-full', GRAVITES[activite.gravite].classe]" aria-hidden="true">
                  <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" :d="GRAVITES[activite.gravite].icone" /></svg>
                </span>
                <div class="min-w-0 flex-1">
                  <p class="font-medium text-gray-900 dark:text-white">{{ activite.label }}</p>
                  <p class="text-sm text-gray-700 dark:text-gray-300">
                    par <strong>{{ activite.utilisateur }}</strong>
                    <span v-if="activite.cible_type"> · {{ libelleType(activite.cible_type) }}</span>
                    <span v-if="activite.paroisse"> · {{ activite.paroisse }}</span>
                  </p>
                </div>
                <time class="shrink-0 text-sm tabular-nums text-gray-700 dark:text-gray-300">{{ activite.heure }}</time>
              </li>
            </ul>
          </section>
        </div>
        <p v-else class="p-6 text-sm text-gray-700 dark:text-gray-300">Aucune action ne correspond à ces filtres.</p>

        <nav v-if="activites.last_page > 1" class="flex items-center justify-between gap-3 border-t border-cream-200 px-5 py-4 text-sm dark:border-gray-700 sm:px-6" aria-label="Pagination">
          <Link v-if="activites.prev_page_url" :href="activites.prev_page_url" class="inline-flex min-h-11 items-center rounded-lg px-3 font-semibold text-accent">Précédent</Link>
          <span v-else />
          <span class="text-gray-700 dark:text-gray-300">Page {{ activites.current_page }} sur {{ activites.last_page }}</span>
          <Link v-if="activites.next_page_url" :href="activites.next_page_url" class="inline-flex min-h-11 items-center rounded-lg px-3 font-semibold text-accent">Suivant</Link>
          <span v-else />
        </nav>
      </Card>

      <!-- Équipe -->
      <Card padding="none" class="h-fit border-t-2 border-gold-500">
        <div class="flex items-center justify-between gap-3 border-b border-cream-200 px-5 py-4 dark:border-gray-700">
          <h2 class="font-display text-xl text-gray-900 dark:text-white">Équipe</h2>
          <Link :href="route('admin.equipe.index')" class="inline-flex min-h-11 items-center text-sm font-semibold text-accent">Gérer les comptes →</Link>
        </div>
        <ul v-if="equipe.length" class="divide-y divide-cream-200 dark:divide-gray-700">
          <li v-for="membre in equipe" :key="membre.id" class="flex items-center gap-3 px-5 py-3.5">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-accent text-sm font-semibold text-white" aria-hidden="true">{{ membre.name.charAt(0).toUpperCase() }}</span>
            <div class="min-w-0 flex-1">
              <p class="truncate font-medium text-gray-900 dark:text-white">{{ membre.name }}</p>
              <p class="truncate text-xs text-gray-700 dark:text-gray-300">{{ membre.email }}</p>
              <p class="text-xs text-gray-700 dark:text-gray-300">
                {{ membre.paroisse ? `${membre.paroisse} · ` : '' }}{{ membre.derniere_connexion ? `vu le ${membre.derniere_connexion}` : 'jamais connecté' }}
              </p>
            </div>
            <div class="flex flex-col items-end gap-1">
              <Badge :variant="membre.role === 'admin' ? 'info' : 'default'" size="sm">{{ libelleRole(membre.role) }}</Badge>
              <Badge v-if="!membre.actif" variant="warning" size="sm">Banni</Badge>
            </div>
          </li>
        </ul>
        <p v-else class="p-6 text-sm text-gray-700 dark:text-gray-300">Aucun membre.</p>
      </Card>
    </div>

    <p class="mt-6 text-center text-xs text-gray-700 dark:text-gray-300">
      Le journal enregistre le type d'action, son auteur et sa cible — jamais de contenu de message, de téléphone ni d'adresse IP.
      Les tâches personnelles de l'agenda n'y figurent pas.
    </p>
  </AdminLayout>
</template>
