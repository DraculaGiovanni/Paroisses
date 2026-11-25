<script setup>
import Input from '@/Components/UI/Input.vue';
import Button from '@/Components/UI/Button.vue';
import { useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const passwordInput = ref(null);
const currentPasswordInput = ref(null);

const form = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const updatePassword = () => {
    form.put(route('password.update'), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
        onError: () => {
            if (form.errors.password) {
                form.reset('password', 'password_confirmation');
                passwordInput.value?.focus();
            }
            if (form.errors.current_password) {
                form.reset('current_password');
                currentPasswordInput.value?.focus();
            }
        },
    });
};
</script>

<template>
    <section>
        <header>
            <h2 class="font-display text-xl text-gray-900 dark:text-white">
                Mot de passe
            </h2>

            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                Utilisez un mot de passe long et unique pour protéger votre compte.
            </p>
        </header>

        <form @submit.prevent="updatePassword" class="mt-6 space-y-5">
            <Input
                id="current_password"
                ref="currentPasswordInput"
                v-model="form.current_password"
                label="Mot de passe actuel"
                type="password"
                :error="form.errors.current_password"
                autocomplete="current-password"
            />

            <Input
                id="new_password"
                ref="passwordInput"
                v-model="form.password"
                label="Nouveau mot de passe"
                type="password"
                :error="form.errors.password"
                autocomplete="new-password"
            />

            <Input
                id="password_confirmation"
                v-model="form.password_confirmation"
                label="Confirmer le mot de passe"
                type="password"
                :error="form.errors.password_confirmation"
                autocomplete="new-password"
            />

            <div class="flex flex-wrap items-center gap-4">
                <Button type="submit" variant="primary" :loading="form.processing">
                    Enregistrer
                </Button>

                <p v-if="form.recentlySuccessful" role="status" class="text-sm text-gray-600 dark:text-gray-400">
                    Enregistré.
                </p>
            </div>
        </form>
    </section>
</template>
