<template>
    <Head :title="`Demande ${intention.code_suivi}`" />

    <AdminLayout>
        <PageHeader
            :title="intention.nom_demandeur"
            :description="`Demande ${intention.code_suivi} — ${intention.type_label}`"
        >
            <template #actions>
                <Button :href="route('admin.intentions.index')" variant="ghost">
                    Retour à la liste
                </Button>
                <Button
                    v-if="whatsapp_url"
                    :href="whatsapp_url"
                    variant="gold"
                    target="_blank"
                    rel="noopener noreferrer"
                >
                    Écrire sur WhatsApp
                </Button>
            </template>
        </PageHeader>

        <div class="grid gap-4 lg:grid-cols-3">
            <Card class="lg:col-span-2">
                <div class="p-5 sm:p-6">
                    <div class="flex flex-wrap items-center gap-3">
                        <Badge :variant="varianteStatut(intention.statut)">
                            {{ intention.statut_label }}
                        </Badge>
                        <span class="font-mono text-sm tracking-wider text-accent">
                            {{ intention.code_suivi }}
                        </span>
                    </div>

                    <dl class="mt-5 grid gap-4 sm:grid-cols-2">
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Téléphone</dt>
                            <dd class="mt-1 text-sm text-gray-900 dark:text-white">
                                {{ intention.telephone || 'Non renseigné' }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Date souhaitée</dt>
                            <dd class="mt-1 text-sm text-gray-900 dark:text-white">
                                {{ intention.date_souhaitee ? formatDate(intention.date_souhaitee) : 'Aucune préférence' }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Messe souhaitée</dt>
                            <dd class="mt-1 text-sm text-gray-900 dark:text-white">
                                {{ intention.horaire_souhaite || 'Aucune préférence' }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Demande reçue le</dt>
                            <dd class="mt-1 text-sm text-gray-900 dark:text-white">
                                {{ formatDate(intention.created_at) }}
                            </dd>
                        </div>
                    </dl>

                    <div class="mt-5 border-t border-cream-200 pt-4 dark:border-gray-700">
                        <h2 class="text-sm font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                            Intention
                        </h2>
                        <p class="mt-2 whitespace-pre-line text-gray-900 dark:text-white">
                            {{ intention.intention }}
                        </p>
                    </div>
                </div>
            </Card>

            <Card>
                <div class="p-5 sm:p-6">
                    <h2 class="text-sm font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                        Programmation
                    </h2>

                    <dl class="mt-3 space-y-3 text-sm">
                        <div>
                            <dt class="text-gray-500 dark:text-gray-400">Date</dt>
                            <dd class="font-medium text-gray-900 dark:text-white">
                                {{ intention.date_programmee ? formatDate(intention.date_programmee) : 'Non programmée' }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-gray-500 dark:text-gray-400">Messe</dt>
                            <dd class="font-medium text-gray-900 dark:text-white">
                                {{ intention.horaire_programme || 'Non précisée' }}
                            </dd>
                        </div>
                        <div v-if="intention.motif_refus">
                            <dt class="text-gray-500 dark:text-gray-400">Motif du refus</dt>
                            <dd class="font-medium text-red-700 dark:text-red-300">
                                {{ intention.motif_refus }}
                            </dd>
                        </div>
                        <div v-if="intention.traitee_par">
                            <dt class="text-gray-500 dark:text-gray-400">Traitée par</dt>
                            <dd class="font-medium text-gray-900 dark:text-white">
                                {{ intention.traitee_par }}
                            </dd>
                        </div>
                    </dl>
                </div>
            </Card>
        </div>

        <Card v-if="intention.paiement.statut !== 'non_requis'" class="mt-4">
            <div class="p-5 sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white">
                        Offrande : {{ formatFcfa(intention.paiement.montant) }}
                    </h2>
                    <Badge :variant="variantePaiement(intention.paiement.statut)" size="sm">
                        {{ intention.paiement.statut_label }}
                    </Badge>
                </div>

                <p v-if="intention.paiement.statut === 'en_attente'" class="mt-3 text-sm text-gray-700 dark:text-gray-300">
                    Le demandeur n'a pas encore envoyé de capture d'écran. Si l'offrande a été remise autrement (espèces, bureau),
                    vous pouvez valider le paiement.
                </p>
                <p v-if="intention.paiement.statut === 'refuse' && intention.paiement.motif_refus" class="mt-3 text-sm text-red-700 dark:text-red-300">
                    Preuve refusée : {{ intention.paiement.motif_refus }}
                </p>

                <div v-if="intention.paiement.a_preuve" class="mt-4">
                    <a :href="route('admin.intentions.preuve', intention.id)" target="_blank" rel="noopener">
                        <img
                            :src="route('admin.intentions.preuve', intention.id)"
                            alt="Capture d'écran du paiement envoyée par le demandeur"
                            class="max-h-96 rounded-xl border border-cream-300 dark:border-gray-700"
                        />
                    </a>
                    <p class="mt-1 text-xs text-gray-600 dark:text-gray-400">
                        Envoyée le {{ formatDate(intention.paiement.preuve_envoyee_le) }}. Cliquez pour l'ouvrir en grand.
                    </p>
                </div>

                <div v-if="intention.paiement.reference" class="mt-4 rounded-xl bg-cream-100 p-4 text-sm dark:bg-gray-800">
                    <p class="text-gray-900 dark:text-white">
                        Numéro de transaction :
                        <strong class="font-mono text-base">{{ intention.paiement.reference }}</strong>
                    </p>
                    <p v-if="intention.paiement.numero_payeur" class="mt-1 text-gray-900 dark:text-white">
                        Numéro du payeur : <strong>{{ intention.paiement.numero_payeur }}</strong>
                    </p>
                    <VerificationSms v-if="intention.paiement.sms && intention.paiement.verification_sms" :sms="intention.paiement.sms" :verification="intention.paiement.verification_sms" />
                    <p class="mt-2 text-gray-700 dark:text-gray-300">
                        Une capture d'écran peut être falsifiée. Retrouvez cette transaction dans le SMS ou le relevé du compte de la paroisse
                        et comparez le montant, la référence et l'expéditeur avant de valider.
                    </p>
                    <label v-if="intention.paiement.statut === 'preuve_envoyee'" class="mt-3 flex min-h-11 items-start gap-2 font-medium text-gray-900 dark:text-white">
                        <input v-model="formPaiement.releve_verifie" type="checkbox" class="mt-1 h-5 w-5 rounded border-cream-300 text-accent focus:ring-accent" />
                        J'ai retrouvé cette transaction ({{ formatFcfa(intention.paiement.montant) }}) sur le relevé de la paroisse.
                    </label>
                    <p v-if="formPaiement.errors.releve_verifie" class="mt-1 text-sm text-red-600">{{ formPaiement.errors.releve_verifie }}</p>
                </div>

                <div v-if="intention.paiement.statut !== 'valide'" class="mt-5 flex flex-wrap gap-3">
                    <Button variant="primary" :loading="formPaiement.processing" @click="validerPaiement">
                        Valider le paiement
                    </Button>
                    <Button v-if="intention.paiement.statut === 'preuve_envoyee'" variant="danger" @click="refusPaiementOuvert = !refusPaiementOuvert">
                        Refuser la preuve
                    </Button>
                </div>

                <form v-if="refusPaiementOuvert" class="mt-4 space-y-3" @submit.prevent="refuserPaiement">
                    <Textarea
                        v-model="formPaiement.motif_refus"
                        label="Motif du refus (visible par le demandeur)"
                        :rows="2"
                        :error="formPaiement.errors.motif_refus || formPaiement.errors.decision"
                        required
                    />
                    <Button type="submit" variant="danger" :loading="formPaiement.processing">Confirmer le refus</Button>
                </form>
                <p v-else-if="formPaiement.errors.decision" class="mt-3 text-sm text-red-600">{{ formPaiement.errors.decision }}</p>
            </div>
        </Card>

        <Card class="mt-4">
            <div class="p-5 sm:p-6">
                <h2 class="text-lg font-semibold text-gray-900 dark:text-white">
                    Actions
                </h2>

                <div v-if="transitions.length > 0" class="mt-4 flex flex-wrap gap-3">
                    <Button
                        v-if="peut('confirmee')"
                        variant="primary"
                        :loading="form.processing && form.statut === 'confirmee'"
                        @click="transitionSimple('confirmee')"
                    >
                        Confirmer
                    </Button>

                    <Button
                        v-if="peut('programmee')"
                        variant="primary"
                        @click="ouvrirProgrammation"
                    >
                        Programmer
                    </Button>

                    <Button
                        v-if="peut('celebree')"
                        variant="secondary"
                        :loading="form.processing && form.statut === 'celebree'"
                        @click="transitionSimple('celebree')"
                    >
                        Marquer célébrée
                    </Button>

                    <Button
                        v-if="peut('refusee')"
                        variant="danger"
                        @click="ouvrirRefus"
                    >
                        Refuser
                    </Button>

                    <Button
                        v-if="peut('annulee')"
                        variant="ghost"
                        @click="showAnnulation = true"
                    >
                        Annuler la demande
                    </Button>
                </div>

                <p v-else class="mt-3 text-sm text-gray-500 dark:text-gray-400">
                    Cette demande est clôturée : aucune transition n'est possible.
                </p>

                <div
                    v-if="panneau === 'programmer'"
                    class="mt-5 rounded-xl border border-cream-300 bg-cream-50 p-4 dark:border-gray-700 dark:bg-gray-800"
                >
                    <h3 class="font-semibold text-gray-900 dark:text-white">Programmer la demande</h3>

                    <div class="mt-3 grid gap-4 sm:grid-cols-2">
                        <Input
                            v-model="form.date_programmee"
                            type="date"
                            label="Date de la messe"
                            :min="aujourdhui"
                            :error="form.errors.date_programmee"
                            required
                        />
                        <Select
                            v-model="form.horaire_programme_id"
                            label="Messe"
                            placeholder="Choisissez une messe"
                            :options="horaireOptions"
                            :error="form.errors.horaire_programme_id"
                            required
                        />
                    </div>

                    <p v-if="form.errors.statut" class="mt-2 text-sm text-red-600 dark:text-red-400">
                        {{ form.errors.statut }}
                    </p>

                    <div class="mt-4 flex flex-wrap gap-3">
                        <Button
                            variant="primary"
                            :loading="form.processing"
                            :disabled="form.processing"
                            @click="soumettre"
                        >
                            Enregistrer la programmation
                        </Button>
                        <Button variant="ghost" @click="fermerPanneau">Annuler</Button>
                    </div>
                </div>

                <div
                    v-if="panneau === 'refuser'"
                    class="mt-5 rounded-xl border border-red-200 bg-red-50 p-4 dark:border-red-900/50 dark:bg-red-950/30"
                >
                    <h3 class="font-semibold text-red-900 dark:text-red-200">Refuser la demande</h3>

                    <div class="mt-3">
                        <Textarea
                            v-model="form.motif_refus"
                            label="Motif du refus"
                            placeholder="Expliquez brièvement le motif…"
                            :maxlength="200"
                            :rows="3"
                            :error="form.errors.motif_refus"
                            required
                        />
                    </div>

                    <p v-if="form.errors.statut" class="mt-2 text-sm text-red-700 dark:text-red-300">
                        {{ form.errors.statut }}
                    </p>

                    <div class="mt-4 flex flex-wrap gap-3">
                        <Button
                            variant="danger"
                            :loading="form.processing"
                            :disabled="form.processing"
                            @click="soumettre"
                        >
                            Confirmer le refus
                        </Button>
                        <Button variant="ghost" @click="fermerPanneau">Annuler</Button>
                    </div>
                </div>
            </div>
        </Card>

        <ConfirmDialog
            v-model:show="showAnnulation"
            title="Annuler la demande"
            message="Êtes-vous sûr de vouloir annuler cette demande ? Cette action est définitive."
            variant="danger"
            @confirm="confirmerAnnulation"
            @cancel="showAnnulation = false"
        />
    </AdminLayout>
</template>

<script setup>
import { computed, ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Card from '@/Components/UI/Card.vue';
import Button from '@/Components/UI/Button.vue';
import Badge from '@/Components/UI/Badge.vue';
import VerificationSms from '@/Components/Admin/VerificationSms.vue';
import Input from '@/Components/UI/Input.vue';
import Select from '@/Components/UI/Select.vue';
import Textarea from '@/Components/UI/Textarea.vue';
import ConfirmDialog from '@/Components/UI/ConfirmDialog.vue';
import { formatFcfa } from '@/Composables/formatFcfa';

const props = defineProps({
    intention: { type: Object, required: true },
    transitions: { type: Array, default: () => [] },
    horaires: { type: Array, default: () => [] },
    aujourdhui: { type: String, required: true },
    whatsapp_url: { type: String, default: null },
});

const VARIANTES = {
    recue: 'info',
    confirmee: 'info',
    programmee: 'success',
    celebree: 'success',
    refusee: 'danger',
    annulee: 'warning',
};

const panneau = ref(null);
const showAnnulation = ref(false);

const VARIANTES_PAIEMENT = {
    en_attente: 'warning',
    preuve_envoyee: 'info',
    valide: 'success',
    refuse: 'danger',
};

const variantePaiement = (statut) => VARIANTES_PAIEMENT[statut] || 'default';

const refusPaiementOuvert = ref(false);
const formPaiement = useForm({ decision: 'valider', motif_refus: '', releve_verifie: false });

function validerPaiement() {
    formPaiement.decision = 'valider';
    formPaiement.motif_refus = '';
    formPaiement.patch(route('admin.intentions.paiement', props.intention.id), { preserveScroll: true });
}

function refuserPaiement() {
    formPaiement.decision = 'refuser';
    formPaiement.patch(route('admin.intentions.paiement', props.intention.id), {
        preserveScroll: true,
        onSuccess: () => { refusPaiementOuvert.value = false; },
    });
}

const form = useForm({
    statut: '',
    date_programmee: '',
    horaire_programme_id: '',
    motif_refus: '',
});

const horaireOptions = computed(() => props.horaires.map((horaire) => ({ value: horaire.id, label: horaire.label })));

function varianteStatut(statut) {
    return VARIANTES[statut] || 'default';
}

function peut(statut) {
    return props.transitions.some((transition) => transition.value === statut);
}

function formatDate(value) {
    if (!value) {
        return '';
    }

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) {
        return value;
    }

    return date.toLocaleDateString('fr-FR', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });
}

function reinitialiser() {
    form.reset();
    form.clearErrors();
    panneau.value = null;
}

function ouvrirProgrammation() {
    reinitialiser();
    form.statut = 'programmee';
    panneau.value = 'programmer';
}

function ouvrirRefus() {
    reinitialiser();
    form.statut = 'refusee';
    panneau.value = 'refuser';
}

function fermerPanneau() {
    reinitialiser();
}

function transitionSimple(statut) {
    reinitialiser();
    form.statut = statut;
    soumettre();
}

function confirmerAnnulation() {
    showAnnulation.value = false;
    transitionSimple('annulee');
}

function soumettre() {
    form.patch(route('admin.intentions.statut', props.intention.id), {
        preserveScroll: true,
        onSuccess: () => reinitialiser(),
    });
}
</script>
