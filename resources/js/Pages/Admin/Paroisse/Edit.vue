<template>
  <Head title="Réglages de la paroisse" />

  <AdminLayout>
    <PageHeader
      eyebrow="Réglages"
      title="Paroisse"
      description="Les informations ci-dessous apparaissent sur la page publique de votre paroisse."
    />

    <!-- Carte de synthèse -->
    <Card padding="none" class="border-t-2 accent-border">
      <div class="flex flex-col gap-5 p-5 sm:flex-row sm:items-center sm:justify-between sm:p-7">
        <div class="flex min-w-0 items-center gap-4">
          <span
            class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full text-white"
            :style="{ backgroundColor: form.couleur_principale || '#1E40AF' }"
          >
            <IconChurch class="h-6 w-6" />
          </span>
          <div class="min-w-0">
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-gold-700 dark:text-gold-300">
              Votre paroisse
            </p>
            <h2 class="mt-1 truncate font-display text-2xl text-gray-900 dark:text-white sm:text-3xl">
              {{ form.nom || paroisse.nom }}
            </h2>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
              {{ form.diocese ? `Diocèse de ${form.diocese}` : 'Diocèse non renseigné' }}
            </p>
          </div>
        </div>

        <Button
          v-if="paroisse.slug"
          :href="route('paroisse.show', paroisse.slug)"
          variant="secondary"
          target="_blank"
          rel="noopener noreferrer"
        >
          Voir la page publique
        </Button>
      </div>
    </Card>

    <form class="mt-6 grid gap-5 sm:gap-6 lg:grid-cols-2" @submit.prevent="submit">
      <!-- Identité et coordonnées -->
      <Card padding="none" class="accent-border border-t-2">
        <div class="border-b border-cream-200 px-5 py-4 dark:border-gray-700 sm:px-6">
          <h2 class="font-display text-xl text-gray-900 dark:text-white">
            Identité & coordonnées
          </h2>
        </div>
        <div class="space-y-5 p-5 sm:p-6">
          <Input
            v-model="form.nom"
            label="Nom de la paroisse"
            :error="form.errors.nom"
            required
            placeholder="Ex : Cathédrale Notre-Dame"
          />

          <Input
            v-model="form.diocese"
            label="Diocèse"
            :error="form.errors.diocese"
            placeholder="Ex : Porto-Novo"
          />

          <Textarea
            v-model="form.adresse"
            label="Adresse"
            :error="form.errors.adresse"
            :rows="2"
            placeholder="Adresse complète de la paroisse"
          />

          <div class="grid gap-5 sm:grid-cols-2">
            <Input
              v-model="form.telephone"
              label="Téléphone"
              type="tel"
              :error="form.errors.telephone"
              placeholder="+229 01 XX XX XX XX"
            />

            <Input
              v-model="form.email"
              label="Adresse e-mail"
              type="email"
              :error="form.errors.email"
              placeholder="paroisse@exemple.com"
            />
          </div>

          <Input
            v-model="form.whatsapp_channel_url"
            label="Lien du groupe ou de la chaîne WhatsApp"
            type="url"
            :error="form.errors.whatsapp_channel_url"
            placeholder="https://chat.whatsapp.com/…"
            hint="Ce lien s'affichera sur la page publique de la paroisse."
          />

          <Input
            v-model="form.localisation"
            label="Localisation (Plus Code, adresse, ville)"
            :error="form.errors.localisation"
            placeholder="Ex : 9C8H+G7J, Rue 203, Cotonou"
            hint="Remplit automatiquement l’adresse, la ville et les coordonnées à l’enregistrement."
          />

          <Input
            v-model="form.ville"
            label="Ville"
            :error="form.errors.ville"
            placeholder="Ex : Cotonou"
          />

          <div class="grid gap-5 sm:grid-cols-2">
            <Input
              v-model="form.latitude"
              type="number"
              step="0.00000001"
              label="Latitude"
              :error="form.errors.latitude"
              placeholder="6.367"
            />
            <Input
              v-model="form.longitude"
              type="number"
              step="0.00000001"
              label="Longitude"
              :error="form.errors.longitude"
              placeholder="2.441"
            />
          </div>

          <div>
            <p class="mb-2 text-sm font-medium text-gray-700 dark:text-gray-300">Placer la paroisse sur la carte</p>
            <CoordinatesPicker
              :latitude="form.latitude"
              :longitude="form.longitude"
              @update:latitude="form.latitude = $event"
              @update:longitude="form.longitude = $event"
            />
            <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">
              Cliquez sur la carte ou déplacez le repère pour remplir les coordonnées. La carte est chargée à la demande.
            </p>
          </div>
        </div>
      </Card>

      <!-- Couleur et aperçu -->
      <Card padding="none" class="accent-border border-t-2" :style="variablesApercu">
        <div class="border-b border-cream-200 px-5 py-4 dark:border-gray-700 sm:px-6">
          <h2 class="font-display text-xl text-gray-900 dark:text-white">
            Couleur d'accent
          </h2>
        </div>
        <div class="space-y-5 p-5 sm:p-6">
          <div>
            <p class="mb-3 text-sm font-medium text-gray-700 dark:text-gray-300">
              Choisissez la couleur principale
            </p>
            <div class="grid grid-cols-6 gap-3 sm:grid-cols-9">
              <button
                v-for="color in colorOptions"
                :key="color.value"
                type="button"
                @click="form.couleur_principale = color.value"
                :class="[
                  'relative flex h-11 items-center justify-center rounded-lg border-2 transition-all touch-target',
                  form.couleur_principale === color.value
                    ? 'border-gray-900 ring-2 ring-offset-2 ring-gray-900 dark:border-white dark:ring-white'
                    : 'border-transparent hover:border-gray-400 dark:hover:border-gray-500',
                ]"
                :style="{ backgroundColor: color.value }"
                :title="color.label"
                :aria-label="color.label"
              >
                <svg
                  v-if="form.couleur_principale === color.value"
                  class="h-5 w-5 text-white drop-shadow"
                  fill="currentColor"
                  viewBox="0 0 20 20"
                  aria-hidden="true"
                >
                  <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                </svg>
              </button>
            </div>

            <p
              v-if="form.errors.couleur_principale && (!couleurValide || !couleurContrasteValide)"
              class="mt-2 text-sm text-red-600 dark:text-red-400"
            >
              {{ form.errors.couleur_principale }}
            </p>
            <p class="mt-3 text-xs leading-relaxed text-gray-500 dark:text-gray-400">
              Toutes les couleurs proposées garantissent un contraste suffisant avec du texte blanc.
            </p>
          </div>

          <div class="rounded-2xl bg-cream-100 p-4 dark:bg-gray-800">
            <p class="mb-3 text-xs font-semibold uppercase tracking-[0.14em] text-gray-500 dark:text-gray-400">
              Aperçu
            </p>
            <div class="flex flex-wrap items-center gap-3">
              <span
                class="inline-flex min-h-11 items-center rounded-xl px-5 text-sm font-semibold text-white"
                :style="{ backgroundColor: form.couleur_principale || '#1E40AF' }"
              >
                Bouton principal
              </span>
              <span
                class="inline-flex min-h-11 items-center rounded-xl border-2 px-4 text-sm font-semibold"
                :style="{ borderColor: form.couleur_principale || '#1E40AF', color: form.couleur_principale || '#1E40AF' }"
              >
                Couleur du jour
              </span>
            </div>
          </div>

          <div class="flex flex-wrap gap-3 border-t border-cream-200 pt-5 dark:border-gray-700">
            <Button type="submit" variant="primary" size="lg" :loading="form.processing">
              Enregistrer
            </Button>
            <Button type="button" variant="secondary" size="lg" :disabled="form.processing" @click="form.reset()">
              Réinitialiser
            </Button>
          </div>
        </div>
      </Card>

      <!-- Bannières défilantes -->
      <Card padding="none" class="border-t-2 border-gold-500 lg:col-span-2">
        <div class="border-b border-cream-200 px-5 py-4 dark:border-gray-700 sm:px-6">
          <h2 class="font-display text-xl text-gray-900 dark:text-white">Bannières défilantes</h2>
          <p class="mt-1 text-sm text-gray-700 dark:text-gray-300">
            Ajoutez d'autres photos : elles défilent avec la bannière principale sur la page publique.
          </p>
        </div>

        <div class="p-5 sm:p-6">
          <div class="mb-6 rounded-2xl bg-cream-100 p-4 dark:bg-gray-800">
            <div class="flex items-start justify-between gap-4">
              <div class="min-w-0">
                <p id="libelle-defilement" class="font-medium text-gray-900 dark:text-white">Défilement automatique</p>
                <p class="mt-1 text-sm text-gray-700 dark:text-gray-300">
                  Activé, les photos défilent toutes seules en fondu. Désactivé, seule la première photo reste affichée.
                  Les visiteurs n'ont aucun bouton : c'est vous qui décidez.
                </p>
              </div>
              <button
                type="button"
                role="switch"
                :aria-checked="form.bannieres_defilement"
                aria-labelledby="libelle-defilement"
                :class="['relative inline-flex h-7 w-12 shrink-0 items-center rounded-full transition-colors', form.bannieres_defilement ? 'bg-accent' : 'bg-gray-400 dark:bg-gray-600']"
                @click="form.bannieres_defilement = !form.bannieres_defilement"
              >
                <span :class="['inline-block h-5 w-5 transform rounded-full bg-white shadow transition-transform', form.bannieres_defilement ? 'translate-x-6' : 'translate-x-1']"></span>
              </button>
            </div>

            <div v-if="form.bannieres_defilement" class="mt-4">
              <label for="bannieres_intervalle" class="block text-sm font-medium text-gray-900 dark:text-white">Durée de chaque photo</label>
              <select
                id="bannieres_intervalle"
                v-model.number="form.bannieres_intervalle"
                class="mt-1 block min-h-11 rounded-xl border-cream-300 bg-white text-sm dark:border-gray-700 dark:bg-gray-900"
              >
                <option v-for="duree in [4, 6, 8, 10, 15]" :key="duree" :value="duree">{{ duree }} secondes</option>
              </select>
            </div>
            <p class="mt-3 text-xs text-gray-700 dark:text-gray-300">
              Ce réglage s'enregistre avec le bouton « Enregistrer » de la page. Les personnes qui ont réduit les animations sur leur appareil voient une photo fixe.
            </p>
          </div>

          <ul v-if="bannieres.length" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <li v-for="banniere in bannieres" :key="banniere.id" class="rounded-2xl border border-cream-300 p-3 dark:border-gray-700">
              <img
                :src="banniere.url"
                alt="Bannière supplémentaire"
                class="aspect-[16/7] w-full rounded-xl object-cover"
                :style="{ objectPosition: `50% ${banniere.position}%` }"
              />
              <label :for="`cadrage-${banniere.id}`" class="mt-3 flex items-center justify-between text-sm font-medium text-gray-700 dark:text-gray-300">
                Cadrage vertical
                <span class="text-xs font-normal text-gray-600 dark:text-gray-400">{{ libelleCadrage(banniere.position) }}</span>
              </label>
              <input
                :id="`cadrage-${banniere.id}`"
                v-model.number="banniere.position"
                type="range"
                min="0"
                max="100"
                step="5"
                class="mt-1 w-full accent-[var(--accent,#1E40AF)]"
                @change="enregistrerCadrage(banniere)"
              />
              <Button type="button" variant="danger" size="sm" class="mt-3" @click="banniereASupprimer = banniere">Supprimer</Button>
            </li>
          </ul>
          <p v-else class="rounded-xl border border-dashed border-cream-300 p-4 text-sm text-gray-700 dark:border-gray-700 dark:text-gray-300">
            Aucune bannière supplémentaire : seule la bannière principale s'affiche.
          </p>

          <div class="mt-5">
            <label for="bannieres_supplementaires" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
              Ajouter des images ({{ bannieres.length }} / 5)
            </label>
            <input
              id="bannieres_supplementaires"
              type="file"
              multiple
              accept="image/jpeg,image/png,image/webp"
              :disabled="bannieres.length >= 5 || envoiBannieres"
              class="mt-2 block min-h-11 w-full text-sm text-gray-600 file:mr-3 file:min-h-11 file:rounded-lg file:border-0 file:bg-accent file:px-4 file:font-semibold file:text-white disabled:opacity-50 dark:text-gray-300"
              @change="ajouterBannieres"
            />
            <p v-if="erreursBannieres.images" class="mt-2 text-sm text-red-600 dark:text-red-400">{{ erreursBannieres.images }}</p>
            <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">
              JPEG, PNG ou WebP, 5 Mo maximum chacune. Format conseillé : paysage (16/9), la partie importante au centre.
            </p>
          </div>
        </div>
      </Card>

      <ConfirmDialog
        :show="banniereASupprimer !== null"
        title="Supprimer cette bannière ?"
        message="Elle disparaîtra du défilement de la page publique."
        variant="danger"
        @confirm="supprimerBanniere"
        @cancel="banniereASupprimer = null"
      />

      <!-- Images, lien public et QR code -->
      <Card padding="none" class="border-t-2 border-gold-500 lg:col-span-2">
        <div class="border-b border-cream-200 px-5 py-4 dark:border-gray-700 sm:px-6">
          <h2 class="font-display text-xl text-gray-900 dark:text-white">
            Images et lien public
          </h2>
        </div>

        <div class="grid gap-6 p-5 sm:p-6 lg:grid-cols-2">
          <div class="space-y-5">
            <div>
              <label for="logo_paroisse" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                Logo de la paroisse
              </label>
              <input
                id="logo_paroisse"
                type="file"
                accept="image/jpeg,image/png,image/webp"
                class="mt-2 block min-h-11 w-full text-sm text-gray-600 file:mr-3 file:min-h-11 file:rounded-lg file:border-0 file:bg-accent file:px-4 file:font-semibold file:text-white dark:text-gray-300"
                @change="onLogoChange"
              />
              <p v-if="form.errors.logo" class="mt-2 text-sm text-red-600 dark:text-red-400">{{ form.errors.logo }}</p>
              <img v-if="aperçuLogo" :src="aperçuLogo" alt="Aperçu du logo" class="mt-4 h-24 w-24 rounded-xl object-contain" />
              <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">JPEG, PNG ou WebP, 2 Mo maximum.</p>
            </div>

            <div>
              <label for="banniere_paroisse" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                Bannière de la page d'accueil
              </label>
              <input
                id="banniere_paroisse"
                type="file"
                accept="image/jpeg,image/png,image/webp"
                class="mt-2 block min-h-11 w-full text-sm text-gray-600 file:mr-3 file:min-h-11 file:rounded-lg file:border-0 file:bg-accent file:px-4 file:font-semibold file:text-white dark:text-gray-300"
                @change="onBanniereChange"
              />
              <p v-if="form.errors.banniere" class="mt-2 text-sm text-red-600 dark:text-red-400">{{ form.errors.banniere }}</p>
              <template v-if="aperçuBanniere">
                <img
                  :src="aperçuBanniere"
                  alt="Aperçu de la bannière principale"
                  class="mt-4 aspect-[16/7] w-full rounded-xl object-cover"
                  :style="{ objectPosition: `50% ${form.banniere_position}%` }"
                />
                <label for="banniere_position" class="mt-3 flex items-center justify-between text-sm font-medium text-gray-700 dark:text-gray-300">
                  Cadrage vertical
                  <span class="text-xs font-normal text-gray-600 dark:text-gray-400">{{ libelleCadrage(form.banniere_position) }}</span>
                </label>
                <input id="banniere_position" v-model.number="form.banniere_position" type="range" min="0" max="100" step="5" class="mt-1 w-full accent-[var(--accent,#1E40AF)]" />
                <p class="mt-1 text-xs text-gray-600 dark:text-gray-400">Déplacez le curseur pour choisir la partie de l'image qui reste visible. N'oubliez pas d'enregistrer.</p>
              </template>
              <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">JPEG, PNG ou WebP, 5 Mo maximum.</p>
            </div>
          </div>

          <div class="rounded-2xl bg-cream-100 p-5 dark:bg-gray-800">
            <p class="text-xs font-semibold uppercase tracking-[0.14em] text-gold-700 dark:text-gold-300">
              Lien de la paroisse
            </p>
            <p class="mt-3 break-all font-display text-lg text-gray-900 dark:text-white">
              {{ urlPublique }}
            </p>
            <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">
              Partagez ce lien ou le QR code ci-dessous pour inviter les paroissiens.
            </p>
            <div class="mt-5 flex flex-wrap items-start gap-5">
              <img
                :src="route('admin.paroisse.qr-code')"
                alt="QR code du lien public de la paroisse"
                class="h-40 w-40 rounded-xl bg-white p-2"
              />
              <a
                :href="route('admin.paroisse.qr-code')"
                download="qr-code-paroisse.svg"
                class="inline-flex min-h-11 items-center rounded-xl bg-accent px-4 text-sm font-semibold text-white hover:bg-accent-hover"
              >
                Télécharger le QR code
              </a>
            </div>
          </div>
        </div>
      </Card>

      <!-- Application mobile -->
      <Card padding="none" class="accent-border border-t-2 lg:col-span-2">
        <div class="border-b border-cream-200 px-5 py-4 dark:border-gray-700 sm:px-6">
          <h2 class="font-display text-xl text-gray-900 dark:text-white">
            Application mobile
          </h2>
        </div>

        <div class="grid gap-6 p-5 sm:p-6 lg:grid-cols-2">
          <div>
            <p class="text-xs font-semibold uppercase tracking-[0.14em] text-gold-700 dark:text-gold-300">
              Lien d'installation
            </p>
            <p class="mt-3 break-all font-display text-lg text-gray-900 dark:text-white">
              {{ urlApplication }}
            </p>
            <p class="mt-2 text-sm leading-relaxed text-gray-600 dark:text-gray-400">
              Partagez ce lien ou le QR code ci-dessous. Les paroissiens n'ont pas besoin de compte :
              l'application est automatiquement rattachée à votre paroisse et reçoit ses notifications.
            </p>
          </div>

          <div class="flex flex-wrap items-start gap-5">
            <img
              :src="route('admin.paroisse.qr-code-app')"
              alt="QR code d'installation de l'application"
              class="h-40 w-40 rounded-xl bg-white p-2"
            />
            <a
              :href="route('admin.paroisse.qr-code-app')"
              download="qr-code-application.svg"
              class="inline-flex min-h-11 items-center rounded-xl bg-accent px-4 text-sm font-semibold text-white hover:bg-accent-hover"
            >
              Télécharger le QR code
            </a>
          </div>
        </div>
      </Card>
    </form>
  </AdminLayout>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import { useForm, Head, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Card from '@/Components/UI/Card.vue';
import Input from '@/Components/UI/Input.vue';
import Textarea from '@/Components/UI/Textarea.vue';
import Button from '@/Components/UI/Button.vue';
import ConfirmDialog from '@/Components/UI/ConfirmDialog.vue';
import IconChurch from '@/Components/Icons/IconChurch.vue';
import CoordinatesPicker from '@/Components/Admin/CoordinatesPicker.vue';
import { accentVars, meetsMinimumContrast } from '@/Composables/accent';

const props = defineProps({
  paroisse: {
    type: Object,
    required: true,
  },
  // Palette unique, fournie par le serveur (App\Support\AccentColors).
  accent_colors: {
    type: Array,
    default: () => [],
  },
});

const form = useForm({
  nom: props.paroisse.nom,
  diocese: props.paroisse.diocese || '',
  localisation: '',
  ville: props.paroisse.ville || '',
  latitude: props.paroisse.latitude ?? '',
  longitude: props.paroisse.longitude ?? '',
  adresse: props.paroisse.adresse || '',
  telephone: props.paroisse.telephone || '',
  email: props.paroisse.email || '',
  whatsapp_channel_url: props.paroisse.whatsapp_channel_url || '',
  couleur_principale: props.paroisse.couleur_principale || '#1E40AF',
  logo: null,
  banniere: null,
  banniere_position: props.paroisse.banniere_position ?? 50,
  bannieres_defilement: props.paroisse.bannieres_defilement ?? true,
  bannieres_intervalle: props.paroisse.bannieres_intervalle ?? 6,
});

const aperçuLogo = ref(props.paroisse.logo_url || null);
const aperçuBanniere = ref(props.paroisse.banniere_url || null);

const urlPublique = computed(() => window.location.origin + '/p/' + props.paroisse.slug);
const urlApplication = computed(() => urlPublique.value + '/app');

const bannieres = ref(props.paroisse.bannieres ?? []);
watch(() => props.paroisse.bannieres, (liste) => { bannieres.value = liste ?? []; });
const banniereASupprimer = ref(null);
const envoiBannieres = ref(false);
const erreursBannieres = ref({});

const libelleCadrage = (position) => (position <= 20 ? 'Haut' : position >= 80 ? 'Bas' : position === 50 ? 'Centre' : `${position} %`);

function ajouterBannieres(event) {
  const fichiers = [...(event.target.files ?? [])];
  if (!fichiers.length) return;

  envoiBannieres.value = true;
  erreursBannieres.value = {};
  router.post(route('admin.paroisse.bannieres.store'), { images: fichiers }, {
    forceFormData: true,
    preserveScroll: true,
    onError: (erreurs) => {
      erreursBannieres.value = { images: erreurs.images ?? Object.values(erreurs)[0] };
    },
    onSuccess: () => {
      event.target.value = '';
    },
    onFinish: () => {
      envoiBannieres.value = false;
    },
  });
}

function enregistrerCadrage(banniere) {
  router.patch(route('admin.paroisse.bannieres.update', banniere.id), { position: banniere.position }, { preserveScroll: true });
}

function supprimerBanniere() {
  const banniere = banniereASupprimer.value;
  banniereASupprimer.value = null;
  if (banniere) {
    router.delete(route('admin.paroisse.bannieres.destroy', banniere.id), { preserveScroll: true });
  }
}

function onLogoChange(event) {
  const fichier = event.target.files?.[0] || null;
  form.logo = fichier;
  aperçuLogo.value = fichier ? URL.createObjectURL(fichier) : props.paroisse.logo_url;
}

function onBanniereChange(event) {
  const fichier = event.target.files?.[0] || null;
  form.banniere = fichier;
  aperçuBanniere.value = fichier ? URL.createObjectURL(fichier) : props.paroisse.banniere_url;
}

const colorOptions = computed(() => props.accent_colors);

const couleurValide = computed(() => /^#[0-9A-Fa-f]{6}$/.test(form.couleur_principale || ''));
const couleurContrasteValide = computed(() => meetsMinimumContrast(form.couleur_principale));
const variablesApercu = computed(() => accentVars(form.couleur_principale));

const submit = () => {
  // Un PUT multipart n'est pas analysé par PHP : on envoie un POST avec
  // _method=PUT (override compris par Laravel) pour conserver les fichiers.
  form.transform((data) => ({ ...data, _method: 'PUT' }))
    .post(route('admin.paroisse.update'), { forceFormData: true });
};
</script>
