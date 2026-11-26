<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    form_token: { type: String, required: true },
});

const form = useForm({
    name: '',
    email: '',
    telephone: '',
    password: '',
    password_confirmation: '',
    reference_colis: '',
    form_token: props.form_token,
});

const submit = () => {
    form.post(route('register'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Créer un compte" />

        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-gold-700 dark:text-gold-300">
            Création de compte
        </p>
        <h1 class="mt-3 font-display text-3xl text-gray-900 dark:text-white sm:text-4xl">
            Créer mon compte fidèle
        </h1>
        <p class="mt-3 text-sm leading-relaxed text-gray-600 dark:text-gray-400">
            Un compte n'est nécessaire que pour prendre rendez-vous avec le curé ou lui écrire.
            La consultation des paroisses reste libre.
        </p>

        <form class="mt-8 space-y-5" @submit.prevent="submit">
            <div class="hidden" aria-hidden="true">
                <label for="reference_colis">Ne pas remplir ce champ</label>
                <input
                    id="reference_colis"
                    v-model="form.reference_colis"
                    type="text"
                    name="reference_colis"
                    tabindex="-1"
                    autocomplete="off"
                />
            </div>
            <input type="hidden" name="form_token" :value="form.form_token" />
            <div>
                <InputLabel for="name" value="Nom complet" />
                <TextInput
                    id="name"
                    type="text"
                    class="mt-2"
                    v-model="form.name"
                    required
                    autofocus
                    autocomplete="name"
                />
                <InputError class="mt-2" :message="form.errors.name" />
            </div>

            <div>
                <InputLabel for="email" value="Adresse e-mail" />
                <TextInput
                    id="email"
                    type="email"
                    class="mt-2"
                    v-model="form.email"
                    required
                    autocomplete="username"
                />
                <InputError class="mt-2" :message="form.errors.email" />
            </div>

            <div>
                <InputLabel for="telephone" value="Téléphone (facultatif)" />
                <TextInput
                    id="telephone"
                    type="tel"
                    class="mt-2"
                    v-model="form.telephone"
                    autocomplete="tel"
                />
                <InputError class="mt-2" :message="form.errors.telephone" />
            </div>

            <div>
                <InputLabel for="password" value="Mot de passe" />
                <TextInput
                    id="password"
                    type="password"
                    class="mt-2"
                    v-model="form.password"
                    required
                    minlength="12"
                    autocomplete="new-password"
                />
                <InputError class="mt-2" :message="form.errors.password" />
            </div>

            <div>
                <InputLabel for="password_confirmation" value="Confirmer le mot de passe" />
                <TextInput
                    id="password_confirmation"
                    type="password"
                    class="mt-2"
                    v-model="form.password_confirmation"
                    required
                    minlength="12"
                    autocomplete="new-password"
                />
                <InputError class="mt-2" :message="form.errors.password_confirmation" />
            </div>

            <InputError :message="form.errors.form_token || form.errors.rate_limit" />

            <div class="flex flex-wrap items-center justify-between gap-3">
                <Link
                    :href="route('login')"
                    class="text-sm font-semibold text-accent underline-offset-4 hover:underline dark:text-spiritual-300"
                >
                    Déjà un compte ? Se connecter
                </Link>

                <PrimaryButton
                    class="w-full sm:w-auto"
                    :class="{ 'opacity-50': form.processing }"
                    :disabled="form.processing"
                >
                    Créer mon compte
                </PrimaryButton>
            </div>
        </form>
    </GuestLayout>
</template>
