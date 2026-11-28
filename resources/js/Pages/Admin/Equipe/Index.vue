<script setup>
import { computed, ref } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Card from '@/Components/UI/Card.vue';
import Input from '@/Components/UI/Input.vue';
import Select from '@/Components/UI/Select.vue';
import Button from '@/Components/UI/Button.vue';
import Badge from '@/Components/UI/Badge.vue';
import Modal from '@/Components/UI/Modal.vue';
import ConfirmDialog from '@/Components/UI/ConfirmDialog.vue';

const props = defineProps({
    members: { type: Array, default: () => [] },
    permissionOptions: { type: Array, default: () => [] },
    paroisses: { type: Array, default: () => [] },
});

const page = usePage();
const estSuperAdmin = computed(() => page.props.auth.user.role === 'super_admin');
const motDePasseTemporaire = computed(() => page.props.flash?.temporary_password || null);

const permissionLabels = {
    'annonces.gerer': 'Annonces',
    'horaires.gerer': 'Horaires',
    'intentions.gerer': 'Demandes de messe',
    'quetes.gerer': 'Quêtes',
    'sacrements.gerer': 'Sacrements',
    'liturgie.gerer': 'Liturgie',
    'messages.lire': 'Messages privés',
    'rendezvous.gerer': 'Rendez-vous',
    'types.messe.gerer': 'Types de messe',
    'dons.gerer': 'Dons',
    'finances.voir': 'Voir les finances',
    'paroisse.parametrer': 'Réglages de la paroisse',
    'journal.voir': 'Journal d’activité',
    'avis.moderer': 'Avis',
};

const roleOptions = [
    { value: 'secretariat', label: 'Secrétaire' },
    { value: 'admin', label: 'Administrateur' },
];

const paroisseOptions = computed(() => [
    { value: '', label: 'Choisir une paroisse' },
    ...props.paroisses.map((paroisse) => ({ value: paroisse.id, label: paroisse.nom })),
]);

const form = useForm({
    name: '',
    email: '',
    role: 'secretariat',
    permissions: ['annonces.gerer', 'horaires.gerer', 'intentions.gerer'],
    paroisse_id: '',
});

const creationOuverte = ref(false);
const recherche = ref('');
const filtreParoisse = ref('');

const membresAffiches = computed(() => {
    const terme = recherche.value.trim().toLowerCase();

    return props.members.filter((membre) => {
        const correspond = terme === '' || `${membre.name} ${membre.email}`.toLowerCase().includes(terme);
        const bonneParoisse = filtreParoisse.value === '' || String(membre.paroisse_id) === String(filtreParoisse.value);

        return correspond && bonneParoisse;
    });
});

const editing = ref(null);
const editForm = useForm({
    role: 'secretariat',
    permissions: [],
});

function creerMembre() {
    form.transform((data) => {
        if (estSuperAdmin.value) {
            return data;
        }

        const { paroisse_id, ...reste } = data;

        return reste;
    }).post(route('admin.equipe.store'), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            creationOuverte.value = false;
        },
    });
}

function ouvrirModification(member) {
    editing.value = member;
    editForm.role = member.role;
    editForm.permissions = [...(member.permissions || [])];
    editForm.clearErrors();
}

function enregistrerModification() {
    editForm.put(route('admin.equipe.update', editing.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            editing.value = null;
        },
    });
}

function basculerActif(member) {
    router.patch(route('admin.equipe.toggle-actif', member.id), {}, { preserveScroll: true });
}

const confirmation = ref({ show: false, action: null, member: null });

const CONFIRMATIONS = {
    reinitialiser: {
        title: 'Réinitialiser le mot de passe ?',
        message: (m) => `L'ancien mot de passe de ${m.name} sera supprimé. Un mot de passe temporaire vous sera affiché une seule fois ; ${m.name} devra en choisir un nouveau à la prochaine connexion.`,
        variant: 'primary',
    },
    bannir: {
        title: 'Bannir ce compte ?',
        message: (m) => `${m.name} sera déconnecté et ne pourra plus se connecter. Son historique est conservé et vous pourrez le réactiver.`,
        variant: 'danger',
    },
    supprimer: {
        title: 'Supprimer définitivement ce compte ?',
        message: (m) => `Le compte de ${m.name} sera effacé pour toujours. Cette action est irréversible ; pour couper l'accès tout en gardant l'historique, préférez « Bannir ».`,
        variant: 'danger',
    },
};

function demanderConfirmation(action, member) {
    confirmation.value = { show: true, action, member };
}

function confirmerAction() {
    const { action, member } = confirmation.value;
    confirmation.value.show = false;

    if (action === 'reinitialiser') {
        router.post(route('admin.equipe.reset-password', member.id), {}, { preserveScroll: true });
    } else if (action === 'supprimer') {
        router.delete(route('admin.equipe.destroy', member.id), { preserveScroll: true });
    } else if (member.actif) {
        basculerActif(member);
    }
}

const confirmationCourante = computed(() => CONFIRMATIONS[confirmation.value.action] ?? { title: '', message: () => '', variant: 'primary' });

function basculerPermission(cible, permission) {
    const index = cible.indexOf(permission);

    if (index === -1) {
        cible.push(permission);
    } else {
        cible.splice(index, 1);
    }
}

function libellePermission(permission) {
    return permissionLabels[permission] || permission;
}

function libelleRole(role) {
    return role === 'admin' ? 'Administrateur' : 'Secrétaire';
}
</script>

<template>
    <Head title="Équipe de la paroisse" />

    <AdminLayout>
        <PageHeader
            :title="estSuperAdmin ? 'Équipes des paroisses' : 'Équipe de la paroisse'"
            description="Gérez les comptes : rôles, permissions, accès et mots de passe."
        >
            <template #actions>
                <Button variant="primary" @click="creationOuverte = true">Ajouter un membre</Button>
            </template>
        </PageHeader>

        <div
            v-if="motDePasseTemporaire"
            class="mb-6 rounded-xl border border-gold-500 bg-gold-50 p-4 text-sm text-spiritual-900 dark:bg-gold-500/10 dark:text-gold-200"
            role="status"
        >
            <p class="font-semibold">Mot de passe temporaire — à noter maintenant, il ne sera plus affiché.</p>
            <p class="mt-2 break-all font-mono text-base font-bold">{{ motDePasseTemporaire }}</p>
            <p class="mt-2">
                Transmettez-le au membre concerné. Un changement de mot de passe sera demandé à sa première connexion.
            </p>
        </div>

        <!-- Recherche -->
        <div class="mb-4 flex flex-wrap items-end gap-3">
            <label class="min-w-56 flex-1 text-sm font-medium text-gray-800 dark:text-gray-200">
                Rechercher
                <input
                    v-model="recherche"
                    type="search"
                    placeholder="Nom ou e-mail"
                    class="mt-1 block min-h-11 w-full rounded-xl border-cream-300 bg-white text-sm dark:border-gray-700 dark:bg-gray-900"
                />
            </label>
            <label v-if="estSuperAdmin" class="text-sm font-medium text-gray-800 dark:text-gray-200">
                Paroisse
                <select v-model="filtreParoisse" class="mt-1 block min-h-11 rounded-xl border-cream-300 bg-white text-sm dark:border-gray-700 dark:bg-gray-900">
                    <option value="">Toutes</option>
                    <option v-for="paroisse in paroisses" :key="paroisse.id" :value="paroisse.id">{{ paroisse.nom }}</option>
                </select>
            </label>
            <p class="pb-3 text-sm text-gray-700 dark:text-gray-300" aria-live="polite">
                {{ membresAffiches.length }} membre(s)
            </p>
        </div>

        <!-- Ordinateur : tableau -->
        <Card padding="none" class="hidden overflow-hidden lg:block">
            <table class="w-full text-left text-sm">
                <thead class="bg-cream-100 text-xs uppercase tracking-wide text-gray-800 dark:bg-gray-800 dark:text-gray-200">
                    <tr>
                        <th scope="col" class="px-5 py-3 font-semibold">Membre</th>
                        <th v-if="estSuperAdmin" scope="col" class="px-3 py-3 font-semibold">Paroisse</th>
                        <th scope="col" class="px-3 py-3 font-semibold">Rôle</th>
                        <th scope="col" class="px-3 py-3 font-semibold">Accès</th>
                        <th scope="col" class="px-3 py-3 font-semibold">Dernière connexion</th>
                        <th scope="col" class="px-5 py-3 text-right font-semibold">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-cream-200 dark:divide-gray-700">
                    <tr v-for="member in membresAffiches" :key="member.id" class="align-top">
                        <td class="px-5 py-4">
                            <p class="font-medium text-gray-900 dark:text-white">{{ member.name }}</p>
                            <p class="text-gray-700 dark:text-gray-300">{{ member.email }}</p>
                            <p class="mt-1 max-w-xs text-xs text-gray-700 dark:text-gray-300">
                                {{ member.permissions.map(libellePermission).join(', ') || 'Aucune permission' }}
                            </p>
                        </td>
                        <td v-if="estSuperAdmin" class="px-3 py-4 text-gray-800 dark:text-gray-200">{{ member.paroisse_nom ?? '—' }}</td>
                        <td class="px-3 py-4">
                            <Badge :variant="member.role === 'admin' ? 'info' : 'default'" size="sm">{{ libelleRole(member.role) }}</Badge>
                        </td>
                        <td class="px-3 py-4">
                            <Badge :variant="member.actif ? 'success' : 'warning'" size="sm">{{ member.actif ? 'Actif' : 'Banni' }}</Badge>
                        </td>
                        <td class="px-3 py-4 text-gray-800 dark:text-gray-200">
                            {{ member.last_login_at ? new Date(member.last_login_at).toLocaleDateString('fr-FR') : 'Jamais' }}
                        </td>
                        <td class="px-5 py-4">
                            <div class="flex flex-wrap justify-end gap-2">
                                <Button variant="secondary" size="sm" @click="ouvrirModification(member)">Modifier</Button>
                                <Button variant="ghost" size="sm" @click="demanderConfirmation('reinitialiser', member)">Mot de passe</Button>
                                <Button v-if="member.actif" variant="ghost" size="sm" @click="demanderConfirmation('bannir', member)">Bannir</Button>
                                <Button v-else variant="secondary" size="sm" @click="basculerActif(member)">Réactiver</Button>
                                <Button v-if="estSuperAdmin" variant="danger" size="sm" @click="demanderConfirmation('supprimer', member)">Supprimer</Button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
            <p v-if="membresAffiches.length === 0" class="p-6 text-sm text-gray-700 dark:text-gray-300">Aucun membre ne correspond.</p>
        </Card>

        <!-- Mobile : cartes -->
        <div class="space-y-3 lg:hidden">
            <p v-if="membresAffiches.length === 0" class="rounded-xl border border-dashed border-cream-300 p-4 text-sm text-gray-700 dark:border-gray-700 dark:text-gray-300">Aucun membre ne correspond.</p>
            <Card v-for="member in membresAffiches" :key="member.id" padding="sm">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="font-medium text-gray-900 dark:text-white">{{ member.name }}</p>
                        <p class="truncate text-sm text-gray-700 dark:text-gray-300">{{ member.email }}</p>
                        <p v-if="estSuperAdmin && member.paroisse_nom" class="text-xs text-gray-700 dark:text-gray-300">{{ member.paroisse_nom }}</p>
                    </div>
                    <div class="flex flex-col items-end gap-1">
                        <Badge :variant="member.role === 'admin' ? 'info' : 'default'" size="sm">{{ libelleRole(member.role) }}</Badge>
                        <Badge :variant="member.actif ? 'success' : 'warning'" size="sm">{{ member.actif ? 'Actif' : 'Banni' }}</Badge>
                    </div>
                </div>
                <p class="mt-2 text-xs text-gray-700 dark:text-gray-300">
                    {{ member.permissions.map(libellePermission).join(', ') || 'Aucune permission' }}
                </p>
                <div class="mt-3 flex flex-wrap gap-2">
                    <Button variant="secondary" size="sm" @click="ouvrirModification(member)">Modifier</Button>
                    <Button variant="ghost" size="sm" @click="demanderConfirmation('reinitialiser', member)">Mot de passe</Button>
                    <Button v-if="member.actif" variant="ghost" size="sm" @click="demanderConfirmation('bannir', member)">Bannir</Button>
                    <Button v-else variant="secondary" size="sm" @click="basculerActif(member)">Réactiver</Button>
                    <Button v-if="estSuperAdmin" variant="danger" size="sm" @click="demanderConfirmation('supprimer', member)">Supprimer</Button>
                </div>
            </Card>
        </div>

        <!-- Création -->
        <Modal v-model:show="creationOuverte" title="Ajouter un membre" size="lg">
            <form id="formulaire-membre" class="space-y-4" @submit.prevent="creerMembre">
                <div class="grid gap-4 sm:grid-cols-2">
                    <Input v-model="form.name" label="Nom complet" :error="form.errors.name" required />
                    <Input v-model="form.email" type="email" label="Adresse e-mail" :error="form.errors.email" required />
                    <Select v-model="form.role" label="Rôle" :options="roleOptions" :error="form.errors.role" required />
                    <Select
                        v-if="estSuperAdmin"
                        v-model="form.paroisse_id"
                        label="Paroisse"
                        :options="paroisseOptions"
                        :error="form.errors.paroisse_id"
                        required
                    />
                </div>

                <fieldset>
                    <legend class="mb-1.5 text-sm font-medium text-gray-700 dark:text-gray-300">Permissions</legend>
                    <p v-if="form.role === 'admin'" class="mb-2 text-xs text-gray-700 dark:text-gray-300">
                        Un administrateur dispose de toutes les permissions.
                    </p>
                    <div class="grid gap-2 sm:grid-cols-2">
                        <label
                            v-for="permission in permissionOptions"
                            :key="permission"
                            class="flex min-h-11 items-center gap-2 text-sm text-gray-700 dark:text-gray-300"
                        >
                            <input
                                type="checkbox"
                                class="rounded border-cream-300 text-accent focus:ring-accent"
                                :checked="form.role === 'admin' || form.permissions.includes(permission)"
                                :disabled="form.role === 'admin'"
                                @change="basculerPermission(form.permissions, permission)"
                            />
                            {{ libellePermission(permission) }}
                        </label>
                    </div>
                    <p v-if="form.errors.permissions" class="mt-1.5 text-sm text-red-600">{{ form.errors.permissions }}</p>
                </fieldset>
            </form>
            <template #footer>
                <Button variant="secondary" @click="creationOuverte = false">Annuler</Button>
                <Button type="submit" form="formulaire-membre" variant="primary" :loading="form.processing">Créer le compte</Button>
            </template>
        </Modal>

        <Modal
            :show="editing !== null"
            title="Modifier le membre"
            @close="editing = null"
            @update:show="!$event && (editing = null)"
        >
            <form v-if="editing" class="space-y-4" @submit.prevent="enregistrerModification">
                <Select
                    v-model="editForm.role"
                    label="Rôle"
                    :options="roleOptions"
                    :error="editForm.errors.role"
                    required
                />

                <fieldset>
                    <legend class="mb-1.5 text-sm font-medium text-gray-700 dark:text-gray-300">Permissions</legend>
                    <div class="grid gap-2 sm:grid-cols-2">
                        <label
                            v-for="permission in permissionOptions"
                            :key="permission"
                            class="flex min-h-11 items-center gap-2 text-sm text-gray-700 dark:text-gray-300"
                        >
                            <input
                                type="checkbox"
                                class="rounded border-cream-300 text-accent focus:ring-accent"
                                :checked="editForm.permissions.includes(permission)"
                                :disabled="editForm.role === 'admin'"
                                @change="basculerPermission(editForm.permissions, permission)"
                            />
                            {{ libellePermission(permission) }}
                        </label>
                    </div>
                </fieldset>

                <div class="flex justify-end gap-3 pt-2">
                    <Button type="button" variant="secondary" @click="editing = null">Annuler</Button>
                    <Button type="submit" variant="primary" :loading="editForm.processing">Enregistrer</Button>
                </div>
            </form>
        </Modal>

        <ConfirmDialog
            v-model:show="confirmation.show"
            :title="confirmationCourante.title"
            :message="confirmation.member ? confirmationCourante.message(confirmation.member) : ''"
            :variant="confirmationCourante.variant"
            @confirm="confirmerAction"
            @cancel="confirmation.show = false"
        />
    </AdminLayout>
</template>
