<script setup>
import Input from '@/Components/UI/Input.vue';
import Button from '@/Components/UI/Button.vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';

defineProps({
    mustVerifyEmail: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const user = usePage().props.auth.user;

const form = useForm({
    name: user.name,
    email: user.email,
    whatsapp_cure_url: user.whatsapp_cure_url || '',
});
</script>

<template>
    <section>
        <header>
            <h2 class="font-display text-xl text-gray-900 dark:text-white">
                Informations personnelles
            </h2>

            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                Modifiez votre nom et votre adresse e-mail.
            </p>
        </header>

        <form
            @submit.prevent="form.patch(route('profile.update'))"
            class="mt-6 space-y-5"
        >
            <Input
                id="profile_name"
                v-model="form.name"
                label="Nom"
                type="text"
                :error="form.errors.name"
                required
                autocomplete="name"
                autofocus
            />

            <Input
                id="profile_email"
                v-model="form.email"
                label="Adresse e-mail"
                type="email"
                :error="form.errors.email"
                required
                autocomplete="username"
            />

            <Input
                v-if="user.role === 'admin'"
                id="profile_whatsapp_cure"
                v-model="form.whatsapp_cure_url"
                label="Lien WhatsApp du curé"
                type="url"
                :error="form.errors.whatsapp_cure_url"
                placeholder="https://wa.me/2290123456789"
                hint="Ce lien s'affiche sur la page publique et la page de rendez-vous de votre paroisse."
            />

            <div v-if="mustVerifyEmail && user.email_verified_at === null">
                <p class="text-sm leading-relaxed text-gray-700 dark:text-gray-300">
                    Votre adresse e-mail n'est pas encore vérifiée.
                    <Link
                        :href="route('verification.send')"
                        method="post"
                        as="button"
                        class="font-semibold text-accent underline underline-offset-4 hover:brightness-95 focus:outline-none focus:ring-2 focus:ring-accent focus:ring-offset-2"
                    >
                        Renvoyer le lien de vérification.
                    </Link>
                </p>

                <p
                    v-if="status === 'verification-link-sent'"
                    role="status"
                    class="mt-2 text-sm font-medium text-green-700 dark:text-green-400"
                >
                    Un nouveau lien de vérification a été envoyé à votre adresse e-mail.
                </p>
            </div>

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
