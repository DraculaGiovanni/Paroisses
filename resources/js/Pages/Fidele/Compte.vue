<script setup>
import { computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import FideleLayout from '@/Layouts/FideleLayout.vue';
import Button from '@/Components/UI/Button.vue';
import Card from '@/Components/UI/Card.vue';
import Badge from '@/Components/UI/Badge.vue';
import NotificationBadge from '@/Components/UI/NotificationBadge.vue';

const props = defineProps({
  auth: { type: Object, required: true },
  paroisse_suivie: { type: Object, default: null },
  paroisses: { type: Array, default: () => [] },
  jour: { type: Object, required: true },
  semaine: { type: Array, default: () => [] },
  horaires_du_jour: { type: Array, default: () => [] },
  prochaine_messe: { type: Object, default: null },
  annonces: { type: Array, default: () => [] },
  chapelet: { type: String, default: null },
  cure_whatsapp_url: { type: String, default: null },
  notifications: { type: Array, default: () => [] },
  messages_resume: { type: Object, required: true },
  rendez_vous: { type: Array, default: () => [] },
  now: { type: String, required: true },
});

const JOURS = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];
const MOIS = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];

const prenom = computed(() => (props.auth.user.name || '').trim().split(/\s+/)[0] || 'cher fidèle');

function dateLongue(iso) {
  const [a, m, j] = iso.split('-').map(Number);
  const date = new Date(a, m - 1, j);

  return `${JOURS[date.getDay()]} ${j} ${MOIS[m - 1]}`;
}

function jourCourt(iso) {
  const [a, m, j] = iso.split('-').map(Number);

  return JOURS[new Date(a, m - 1, j).getDay()].slice(0, 3);
}

const salutation = computed(() => {
  const heure = new Date(props.now).getHours();

  return heure < 5 || heure >= 18 ? 'Bonsoir' : 'Bonjour';
});

const aujourdhui = computed(() => dateLongue(props.jour.date));

const prochaineMesseLibelle = computed(() => {
  const messe = props.prochaine_messe;
  if (!messe) return null;
  if (messe.status === 'en_cours') return `En cours jusqu’à ${messe.until}`;

  return `${messe.jour_label} à ${messe.heure}`;
});

const nonLues = computed(() => props.notifications.filter((notification) => !notification.read_at).length);

function marquerLue(notification) {
  router.patch(route('compte.notifications.lue', notification.id), {}, { preserveScroll: true });
}

function suivre(paroisse) {
  router.post(route('compte.paroisse.suivre', paroisse.slug));
}

function quitter() {
  router.post(route('compte.paroisse.quitter'));
}

const ICONES = {
  message: 'M3 8l9 6 9-6M5 5h14a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2z',
  rdv: 'M8 7V3m8 4V3M4 11h16M5 5h14a1 1 0 011 1v14a1 1 0 01-1 1H5a1 1 0 01-1-1V6a1 1 0 011-1z',
  intention: 'M12 21s-7-4.35-7-10a4 4 0 017-2.65A4 4 0 0119 11c0 5.65-7 10-7 10z',
  priere: 'M12 3v18M7 8h10',
  lectures: 'M4 5a2 2 0 012-2h12v16H6a2 2 0 00-2 2V5zM8 7h6M8 11h6',
  eglise: 'M12 2v4m-2-2h4M5 21V11l7-5 7 5v10M9 21v-5a3 3 0 016 0v5',
  sacrement: 'M12 2v20M6 8h12',
  don: 'M12 21s-7-4.35-7-10a4 4 0 017-2.65A4 4 0 0119 11c0 5.65-7 10-7 10zM12 9v6M9 12h6',
  carte: 'M12 21s-6-5.686-6-11a6 6 0 1112 0c0 5.314-6 11-6 11zM12 12a2 2 0 100-4 2 2 0 000 4z',
};

const actions = computed(() => {
  const slug = props.paroisse_suivie?.slug;
  const carte = { libelle: 'Paroisses proches', aide: 'Carte, distance et messes', href: route('paroisses.proches'), icone: 'carte' };
  if (!slug) return [carte];

  return [
    { libelle: 'Écrire au curé', aide: 'Message et réponse', href: route('compte.messages'), icone: 'message' },
    { libelle: 'Rendez-vous', aide: 'Choisir un créneau', href: route('paroisse.rendezvous.index', slug), icone: 'rdv' },
    { libelle: 'Demander une messe', aide: 'Une intention', href: route('paroisse.intentions.nouvelle', slug), icone: 'intention' },
    { libelle: 'Prier', aide: 'Prières et chapelet', href: route('paroisse.prieres', slug), icone: 'priere' },
    { libelle: 'Faire un don', aide: 'Soutenir la paroisse', href: route('paroisse.dons.index', slug), icone: 'don' },
    { libelle: 'Sacrements', aide: 'Baptême, mariage…', href: route('paroisse.sacrements.index', slug), icone: 'sacrement' },
    { libelle: 'Lectures du jour', aide: 'Source AELF', href: route('paroisse.lectures', slug), icone: 'lectures' },
    { libelle: 'Ma paroisse', aide: 'Horaires et annonces', href: route('paroisse.show', slug), icone: 'eglise' },
    carte,
  ];
});

const MYSTERES = {
  'mysteres-joyeux': 'Mystères joyeux',
  'mysteres-douloureux': 'Mystères douloureux',
  'mysteres-glorieux': 'Mystères glorieux',
  'mysteres-lumineux': 'Mystères lumineux',
};
</script>

<template>
  <FideleLayout>
    <Head title="Mon espace" />

    <!-- Accueil personnalisé et jour liturgique -->
    <section
      class="relative overflow-hidden rounded-3xl border border-cream-300 bg-white p-6 shadow-soft dark:border-gray-700 dark:bg-gray-900 sm:p-8"
      aria-labelledby="titre-accueil"
    >
      <span class="absolute inset-y-0 left-0 w-2 transition-colors duration-700" :style="{ backgroundColor: jour.color.hex }" aria-hidden="true" />
      <p class="text-xs font-semibold uppercase tracking-[0.18em] text-gold-700 dark:text-gold-300">{{ aujourdhui }}</p>
      <h1 id="titre-accueil" class="mt-2 font-display text-3xl text-gray-900 dark:text-white sm:text-4xl">
        {{ salutation }}, {{ prenom }}
      </h1>

      <div class="mt-5 flex flex-wrap items-center gap-x-4 gap-y-2 text-sm">
        <span class="inline-flex items-center gap-2 font-semibold text-gray-900 dark:text-white">
          <span class="h-3.5 w-3.5 rounded-full border border-black/20" :style="{ backgroundColor: jour.color.hex }" aria-hidden="true" />
          {{ jour.main_name }}
        </span>
        <Badge variant="default" size="sm">{{ jour.season_label }}</Badge>
        <span class="text-gray-600 dark:text-gray-300">Couleur liturgique : {{ jour.color.label }}</span>
      </div>

      <div class="mt-6 flex flex-wrap gap-3">
        <Button v-if="paroisse_suivie" variant="primary" :href="route('paroisse.lectures', paroisse_suivie.slug)">Lire l’Évangile du jour</Button>
        <Button variant="secondary" :href="route('compte.calendrier')">Ouvrir le calendrier</Button>
      </div>
    </section>

    <!-- Aucune paroisse suivie : choix -->
    <section v-if="!paroisse_suivie" class="mt-8" aria-labelledby="titre-choix">
      <h2 id="titre-choix" class="font-display text-2xl text-gray-900 dark:text-white">Choisissez votre paroisse</h2>
      <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">
        Votre tableau de bord affichera ses messes, ses annonces et son calendrier. Vous pourrez en changer à tout moment.
      </p>
      <ul v-auto-animate="{ duration: 300 }" class="mt-4 grid gap-3 sm:grid-cols-2">
        <li v-for="paroisse in paroisses" :key="paroisse.slug">
          <button
            type="button"
            class="flex min-h-16 w-full items-center gap-4 rounded-2xl border border-cream-300 bg-white p-4 text-left transition duration-300 hover:-translate-y-0.5 hover:shadow-soft-lg dark:border-gray-700 dark:bg-gray-900"
            @click="suivre(paroisse)"
          >
            <img v-if="paroisse.logo_url" :src="paroisse.logo_url" alt="" class="h-12 w-12 rounded-full object-cover" />
            <span v-else class="flex h-12 w-12 items-center justify-center rounded-full text-xl text-white" :style="{ backgroundColor: paroisse.couleur_principale }" aria-hidden="true">✝</span>
            <span class="min-w-0">
              <span class="block truncate font-semibold text-gray-900 dark:text-white">{{ paroisse.nom }}</span>
              <span class="block truncate text-sm text-gray-600 dark:text-gray-400">{{ [paroisse.ville, paroisse.diocese].filter(Boolean).join(' · ') }}</span>
            </span>
          </button>
        </li>
      </ul>
      <p v-if="paroisses.length === 0" class="mt-4 text-sm text-gray-600 dark:text-gray-400">Aucune paroisse n’est encore enregistrée.</p>
    </section>

    <template v-else>
      <!-- Actions rapides -->
      <section class="mt-8" aria-labelledby="titre-actions">
        <h2 id="titre-actions" class="sr-only">Actions rapides</h2>
        <ul class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-6">
          <li v-for="action in actions" :key="action.libelle">
            <Link
              :href="action.href"
              class="flex h-full min-h-28 flex-col items-start justify-between rounded-2xl border border-cream-300 bg-white p-4 transition duration-300 hover:-translate-y-1 hover:border-accent hover:shadow-soft-lg dark:border-gray-700 dark:bg-gray-900"
            >
              <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-accent-soft text-accent" aria-hidden="true">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                  <path stroke-linecap="round" stroke-linejoin="round" :d="ICONES[action.icone]" />
                </svg>
              </span>
              <span>
                <span class="block text-sm font-semibold text-gray-900 dark:text-white">{{ action.libelle }}</span>
                <span class="block text-xs text-gray-500 dark:text-gray-400">{{ action.aide }}</span>
              </span>
            </Link>
          </li>
        </ul>
      </section>

      <div class="mt-8 grid gap-6 lg:grid-cols-2">
        <!-- Prochaine messe + aujourd'hui -->
        <Card>
          <p class="text-xs font-semibold uppercase tracking-[0.18em] text-gold-700 dark:text-gold-300">Prochaine messe</p>
          <template v-if="prochaine_messe">
            <p class="mt-2 font-display text-3xl text-gray-900 dark:text-white">{{ prochaine_messe.heure }}</p>
            <p class="mt-1 text-sm font-semibold text-accent">{{ prochaineMesseLibelle }}</p>
            <p v-if="prochaine_messe.lieu" class="mt-1 text-sm text-gray-600 dark:text-gray-300">{{ prochaine_messe.lieu }}</p>
          </template>
          <p v-else class="mt-2 text-sm text-gray-600 dark:text-gray-300">Aucune messe programmée pour le moment.</p>

          <div class="mt-5 border-t border-cream-200 pt-4 dark:border-gray-800">
            <h3 class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Aujourd’hui à la paroisse</h3>
            <ul v-if="horaires_du_jour.length" class="mt-2 space-y-1 text-sm text-gray-700 dark:text-gray-300">
              <li v-for="horaire in horaires_du_jour" :key="horaire.id">
                <span class="font-semibold text-gray-900 dark:text-white">{{ horaire.heure }}</span>
                · {{ horaire.type_label ?? horaire.type }}<template v-if="horaire.lieu"> · {{ horaire.lieu }}</template>
              </li>
            </ul>
            <p v-else class="mt-2 text-sm text-gray-600 dark:text-gray-400">Aucun horaire enregistré aujourd’hui.</p>
          </div>
        </Card>

        <!-- Prière du jour -->
        <Card>
          <p class="text-xs font-semibold uppercase tracking-[0.18em] text-gold-700 dark:text-gold-300">Prière du jour</p>
          <h2 class="mt-2 font-display text-2xl text-gray-900 dark:text-white">Le chapelet</h2>
          <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">Aujourd’hui, on médite les <strong>{{ (MYSTERES[chapelet] ?? '').toLowerCase() }}</strong>.</p>
          <div class="mt-5 flex flex-wrap gap-3">
            <Button variant="gold" :href="route('paroisse.chapelet', paroisse_suivie.slug)">Prier le chapelet</Button>
            <Button variant="secondary" :href="route('paroisse.prieres', paroisse_suivie.slug)">Toutes les prières</Button>
          </div>
        </Card>
      </div>

      <!-- Semaine liturgique -->
      <section class="mt-8" aria-labelledby="titre-semaine">
        <div class="flex items-end justify-between gap-3">
          <h2 id="titre-semaine" class="font-display text-2xl text-gray-900 dark:text-white">Cette semaine</h2>
          <Link :href="route('compte.calendrier')" class="text-sm font-semibold text-accent">Voir le calendrier →</Link>
        </div>
        <ul class="-mx-4 mt-3 flex snap-x gap-3 overflow-x-auto px-4 pb-2 sm:mx-0 sm:grid sm:grid-cols-7 sm:overflow-visible sm:px-0">
          <li v-for="(jourSemaine, index) in semaine" :key="jourSemaine.date" class="w-36 shrink-0 snap-start sm:w-auto">
            <Link
              :href="route('compte.calendrier', { mois: jourSemaine.date.slice(0, 7) })"
              :class="[
                'flex h-full min-h-32 flex-col gap-2 rounded-2xl border p-3 transition duration-300 hover:-translate-y-0.5',
                index === 0 ? 'border-accent bg-accent-soft ring-2 ring-accent dark:bg-gray-800' : 'border-cream-300 bg-white dark:border-gray-700 dark:bg-gray-900',
              ]"
            >
              <span class="text-xs font-semibold uppercase text-gray-500 dark:text-gray-400">{{ index === 0 ? 'Aujourd’hui' : jourCourt(jourSemaine.date) }}</span>
              <span class="text-lg font-semibold text-gray-900 dark:text-white">{{ Number(jourSemaine.date.slice(8)) }}</span>
              <span class="line-clamp-3 text-xs leading-4 text-gray-700 dark:text-gray-300">{{ jourSemaine.nom }}</span>
              <span class="mt-auto flex items-center gap-1.5 text-[0.65rem] text-gray-500 dark:text-gray-400">
                <span class="h-2.5 w-2.5 rounded-full border border-black/20" :style="{ backgroundColor: jourSemaine.couleur.hex }" aria-hidden="true" />
                {{ jourSemaine.couleur.label }}
              </span>
            </Link>
          </li>
        </ul>
      </section>

      <div class="mt-8 grid gap-6 lg:grid-cols-2">
        <!-- Rendez-vous -->
        <Card>
          <div class="flex items-center justify-between gap-3">
            <h2 class="font-display text-2xl text-gray-900 dark:text-white">Mes rendez-vous</h2>
            <Link :href="route('paroisse.rendezvous.index', paroisse_suivie.slug)" class="text-sm font-semibold text-accent">Prendre rendez-vous</Link>
          </div>
          <ul v-auto-animate="{ duration: 300 }" class="mt-4 space-y-3">
            <li v-for="rdv in rendez_vous" :key="rdv.id" class="flex items-center gap-3 rounded-xl bg-cream-100 p-3 dark:bg-gray-800">
              <span class="w-14 shrink-0 text-center">
                <span class="block text-xs uppercase text-gray-500 dark:text-gray-400">{{ jourCourt(rdv.date) }}</span>
                <span class="block text-lg font-semibold text-gray-900 dark:text-white">{{ Number(rdv.date.slice(8)) }}</span>
              </span>
              <span class="min-w-0 flex-1 text-sm">
                <span class="block font-semibold text-gray-900 dark:text-white">{{ rdv.heure }} · {{ rdv.paroisse }}</span>
                <span v-if="rdv.motif" class="block truncate text-gray-600 dark:text-gray-400">{{ rdv.motif }}</span>
              </span>
              <Badge :variant="rdv.statut === 'valide' ? 'success' : 'warning'" size="sm">{{ rdv.statut_label }}</Badge>
            </li>
          </ul>
          <p v-if="rendez_vous.length === 0" class="mt-4 text-sm text-gray-600 dark:text-gray-400">Aucun rendez-vous à venir.</p>
        </Card>

        <!-- Messages au curé -->
        <Card>
          <div class="flex items-center justify-between gap-3">
            <h2 class="font-display text-2xl text-gray-900 dark:text-white">Messages au curé</h2>
            <Link :href="route('compte.messages')" class="text-sm font-semibold text-accent">Ouvrir</Link>
          </div>
          <div class="mt-4 flex gap-3 text-center">
            <div class="flex-1 rounded-xl bg-cream-100 p-3 dark:bg-gray-800">
              <p class="font-display text-3xl text-gray-900 dark:text-white">{{ messages_resume.non_lus }}</p>
              <p class="text-xs text-gray-600 dark:text-gray-400">message(s) du curé non lu(s)</p>
            </div>
            <div class="flex-1 rounded-xl bg-cream-100 p-3 dark:bg-gray-800">
              <p class="font-display text-3xl text-gray-900 dark:text-white">{{ messages_resume.total }}</p>
              <p class="text-xs text-gray-600 dark:text-gray-400">message(s) échangé(s)</p>
            </div>
          </div>
          <div v-if="messages_resume.dernier" class="mt-4 text-sm">
            <p
              :class="[
                'rounded-2xl px-3 py-2',
                messages_resume.dernier.moi
                  ? 'ml-6 rounded-br-sm bg-accent text-white'
                  : 'mr-6 rounded-bl-sm border border-cream-300 bg-white text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200',
              ]"
            >
              {{ messages_resume.dernier.apercu }}
            </p>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ messages_resume.dernier.date }}</p>
          </div>
          <p v-else class="mt-4 text-sm text-gray-600 dark:text-gray-400">Vous n’avez pas encore écrit au curé.</p>
          <div class="mt-4 flex flex-wrap gap-3">
            <Button variant="primary" size="sm" :href="route('compte.messages')">Écrire un message</Button>
            <Button v-if="cure_whatsapp_url" variant="gold" size="sm" :href="cure_whatsapp_url">WhatsApp du curé</Button>
          </div>
        </Card>
      </div>

      <!-- Annonces -->
      <section v-if="annonces.length" class="mt-8" aria-labelledby="titre-annonces">
        <div class="flex items-end justify-between gap-3">
          <h2 id="titre-annonces" class="font-display text-2xl text-gray-900 dark:text-white">Annonces de la paroisse</h2>
          <Link :href="route('paroisse.annonces.index', paroisse_suivie.slug)" class="text-sm font-semibold text-accent">Toutes les annonces →</Link>
        </div>
        <ul class="mt-3 grid gap-3 md:grid-cols-3">
          <li v-for="annonce in annonces" :key="annonce.id">
            <Link :href="annonce.url" class="block h-full overflow-hidden rounded-2xl border border-cream-300 bg-white transition duration-300 hover:-translate-y-0.5 hover:shadow-soft-lg dark:border-gray-700 dark:bg-gray-900">
              <img v-if="annonce.image_url" :src="annonce.image_url" alt="" class="h-32 w-full object-cover" loading="lazy" />
              <div class="p-4">
                <div class="flex items-center gap-2">
                  <Badge :variant="annonce.epinglee ? 'warning' : 'default'" size="sm">{{ annonce.categorie_label }}</Badge>
                  <span class="text-xs text-gray-500 dark:text-gray-400">{{ annonce.date }}</span>
                </div>
                <h3 class="mt-2 font-semibold text-gray-900 dark:text-white">{{ annonce.titre }}</h3>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">{{ annonce.extrait }}</p>
              </div>
            </Link>
          </li>
        </ul>
      </section>
    </template>

    <!-- Notifications -->
    <section class="mt-8" aria-labelledby="titre-notifications">
      <div class="flex items-center justify-between gap-3">
        <h2 id="titre-notifications" class="flex items-center gap-3 font-display text-2xl text-gray-900 dark:text-white">
          Mes notifications <NotificationBadge />
        </h2>
        <Link :href="route('compte.notifications')" class="text-sm font-semibold text-accent">Tout voir →</Link>
      </div>
      <div v-auto-animate="{ duration: 300 }" class="mt-3 space-y-3">
        <Card v-for="notification in notifications" :key="notification.id" padding="sm">
          <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
              <p class="font-semibold text-gray-900 dark:text-white">{{ notification.titre }}</p>
              <p class="mt-1 text-sm text-gray-700 dark:text-gray-300">{{ notification.message }}</p>
              <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ notification.created_at }}</p>
            </div>
            <Badge :variant="notification.read_at ? 'default' : 'warning'" size="sm">
              {{ notification.read_at ? 'Lue' : 'Non lue' }}
            </Badge>
          </div>
          <div class="mt-3 flex flex-wrap gap-2">
            <Button v-if="notification.donnees?.urls?.rendezvous" variant="secondary" size="sm" :href="notification.donnees.urls.rendezvous">
              Choisir un autre créneau
            </Button>
            <Button v-if="notification.donnees?.urls?.message" variant="secondary" size="sm" :href="notification.donnees.urls.message">
              Écrire au curé
            </Button>
            <Button v-if="notification.donnees?.whatsapp_url" variant="gold" size="sm" :href="notification.donnees.whatsapp_url">
              Prévenir sur WhatsApp
            </Button>
            <Button v-if="!notification.read_at" variant="ghost" size="sm" @click="marquerLue(notification)">
              Marquer comme lue
            </Button>
          </div>
        </Card>
      </div>
      <p v-if="notifications.length === 0" class="mt-3 text-sm text-gray-600 dark:text-gray-400">Aucune notification pour le moment.</p>
    </section>

    <p v-if="paroisse_suivie" class="mt-10 text-sm text-gray-600 dark:text-gray-400">
      Vous suivez <strong>{{ paroisse_suivie.nom }}</strong>.
      <button type="button" class="font-semibold text-accent hover:underline" @click="quitter">Changer de paroisse</button>
    </p>
  </FideleLayout>
</template>
