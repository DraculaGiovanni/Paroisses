<script setup>
import Input from '@/Components/UI/Input.vue';
import Button from '@/Components/UI/Button.vue';
import Modal from '@/Components/UI/Modal.vue';
import { useForm } from '@inertiajs/vue3';
import { nextTick, ref } from 'vue';

const confirmingUserDeletion = ref(false);
const passwordInput = ref(null);

const form = useForm({
    password: '',
});

const confirmUserDeletion = () => {
    confirmingUserDeletion.value = true;

    nextTick(() => passwordInput.value?.focus());
};

const deleteUser = () => {
    form.delete(route('profile.destroy'), {
        preserveScroll: true,
        onSuccess: () => closeModal(),
        onError: () => passwordInput.value?.focus(),
        onFinish: () => form.reset(),
    });
};

const closeModal = () => {
    confirmingUserDeletion.value = false;
    form.clearErrors();
    form.reset();
};
</script>

<template>
    <section class="space-y-5">
        <header>
            <h2 class="font-display text-xl text-gray-900 dark:text-white">
                Supprimer le compte
            </h2>

            <p class="mt-1 text-sm leading-relaxed text-gray-600 dark:text-gray-400">
                La suppression du compte efface définitivement ses données. Assurez-vous
                d'avoir conservé les informations qui vous sont utiles avant de continuer.
            </p>
        </header>

        <Button type="button" variant="danger" @click="confirmUserDeletion">
            Supprimer mon compte
        </Button>

        <Modal
            :show="confirmingUserDeletion"
            title="Supprimer le compte"
            @close="closeModal"
        >
            <div class="space-y-4">
                <p class="text-sm leading-relaxed text-gray-600 dark:text-gray-400">
                    Cette action est définitive. Saisissez votre mot de passe pour confirmer
                    la suppression de votre compte.
                </p>

                <Input
                    id="delete_password"
                    ref="passwordInput"
                    v-model="form.password"
                    label="Mot de passe"
                    type="password"
                    :error="form.errors.password"
                    placeholder="Votre mot de passe"
                    autocomplete="current-password"
                    @keyup.enter="deleteUser"
                />
            </div>

            <template #footer>
                <Button type="button" variant="secondary" @click="closeModal">
                    Annuler
                </Button>
                <Button
                    type="button"
                    variant="danger"
                    :disabled="form.processing"
                    @click="deleteUser"
                >
                    Supprimer définitivement
                </Button>
            </template>
        </Modal>
    </section>
</template>
