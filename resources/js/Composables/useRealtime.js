import { onMounted, onUnmounted, ref } from 'vue';
import { router, usePage } from '@inertiajs/vue3';

/**
 * Écoute les canaux privés quand le service temps réel est configuré.
 * Sans configuration (BROADCAST_CONNECTION=log/null), aucun client n'est créé :
 * la page continue de fonctionner avec les notifications chargées côté serveur.
 */
export function useRealtime() {
    const page = usePage();
    const nonLues = ref(page.props.menu?.notifications_non_lues ?? 0);
    let echo = null;
    let canaux = [];

    function surEvenement() {
        nonLues.value += 1;
        router.reload({ only: ['menu', 'notifications_popup'], preserveScroll: true });
    }

    async function initialiser() {
        const configuration = page.props.broadcasting;
        const utilisateur = page.props.auth?.user;

        if (!configuration?.enabled || !utilisateur) {
            return;
        }

        try {
            const { creerEcho } = await import('@/echo');
            echo = creerEcho(configuration);

            if (!echo) {
                return;
            }

            const canalUtilisateur = echo.private(`user.${utilisateur.id}`);
            // Rappel de l'agenda : la bannière se met à jour immédiatement.
            canalUtilisateur.listen('RappelDeclenche', () => {
                window.dispatchEvent(new Event('rappels:rafraichir'));
                if (utilisateur.role === 'fidele') {
                    surEvenement();
                }
            });

            for (const evenement of ['NotificationFideleCree', 'RendezVousValide', 'RendezVousDeplace', 'CreneauIndisponible']) {
                canalUtilisateur.listen(evenement, surEvenement);
            }

            canaux.push(canalUtilisateur);

            if (utilisateur.paroisse_id) {
                const canalParoisse = echo.private(`paroisse.${utilisateur.paroisse_id}`);
                for (const evenement of ['RendezVousCree', 'MessageCureEnvoye', 'IntentionMesseCree']) {
                    canalParoisse.listen(evenement, surEvenement);
                }

                canaux.push(canalParoisse);
            }
        } catch {
            // Service indisponible : on reste sur les notifications serveur.
            echo = null;
        }
    }

    onMounted(initialiser);

    onUnmounted(() => {
        for (const canal of canaux) {
            echo?.leave(canal.name);
        }

        echo?.disconnect();
    });

    return { nonLues };
}
