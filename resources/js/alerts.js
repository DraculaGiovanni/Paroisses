import Swal from 'sweetalert2';
import { router } from '@inertiajs/vue3';

/**
 * Alertes et pop-ups de toute l'application (SweetAlert2), branchés une seule
 * fois sur le routeur Inertia :
 *  - messages flash (création, modification, suppression…) en bulle ;
 *  - confirmation avant toute suppression (visite DELETE) ;
 *  - erreurs de formulaire ;
 *  - pop-ups pour les nouvelles notifications (fidèle) et les nouvelles demandes (équipe).
 * Mouvements doux, désactivés si l'utilisateur préfère moins d'animations.
 */

const reducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const accentColor = () => {
    const triplet = getComputedStyle(document.documentElement).getPropertyValue('--accent').trim();

    return triplet ? `rgb(${triplet})` : '#1E40AF';
};

function base() {
    return Swal.mixin({
        confirmButtonColor: accentColor(),
        cancelButtonColor: '#6B7280',
        showClass: reducedMotion() ? { popup: '', backdrop: '' } : { popup: 'swal2-show' },
        hideClass: reducedMotion() ? { popup: '', backdrop: '' } : { popup: 'swal2-hide' },
    });
}

function toast() {
    return base().mixin({
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        showCloseButton: true,
        timer: 4500,
        timerProgressBar: !reducedMotion(),
    });
}

export function notify(icon, title, text = '') {
    return toast().fire({ icon, title, text });
}

/** Pose un drapeau : la prochaine suppression a déjà été confirmée par la page. */
let suppressionDejaConfirmee = false;
export function suppressionConfirmee() {
    suppressionDejaConfirmee = true;
    setTimeout(() => {
        suppressionDejaConfirmee = false;
    }, 1500);
}

const LIBELLES_COMPTEURS = {
    intentions_nouvelles: ['Nouvelle demande de messe', 'admin.intentions.index'],
    messages_cure_nouveaux: ['Nouveau message d’un fidèle', 'admin.messagerie.index'],
    rendezvous_nouveaux: ['Nouvelle demande de rendez-vous', 'admin.rendezvous.index'],
    contacts_a_accepter: ['Un fidèle demande à écrire au curé', 'admin.messagerie.index'],
    paiements_a_verifier: ['Preuve de paiement à vérifier', 'admin.intentions.index'],
    dons_a_verifier: ['Nouveau don à vérifier', 'admin.dons.index'],
    sacrements_nouveaux: ['Nouvelle demande de sacrement', 'admin.sacrements.index'],
};

const CLE_VUES = 'paroisses.notifications.vues';
let dernierMenu = null;
let fileNotifications = Promise.resolve();

function idsVus() {
    try {
        return new Set(JSON.parse(localStorage.getItem(CLE_VUES) || '[]'));
    } catch {
        return new Set();
    }
}

function memoriserVu(id) {
    const vus = idsVus();
    vus.add(id);
    localStorage.setItem(CLE_VUES, JSON.stringify([...vus].slice(-100)));
}

function popupNotificationsFidele(notifications) {
    const vus = idsVus();

    for (const notification of notifications.filter((item) => !vus.has(item.id))) {
        memoriserVu(notification.id);
        // File d'attente : un pop-up à la fois, sans se chevaucher.
        fileNotifications = fileNotifications.then(() =>
            base()
                .fire({
                    icon: 'info',
                    title: notification.titre,
                    text: notification.message,
                    showCancelButton: true,
                    confirmButtonText: 'Voir',
                    cancelButtonText: 'Plus tard',
                })
                .then((resultat) => {
                    if (resultat.isConfirmed) {
                        router.visit(notification.url || route('compte.edit'));
                    }
                }),
        );
    }
}

function alertesEquipe(menu) {
    if (dernierMenu !== null) {
        for (const [cle, [libelle, nomRoute]] of Object.entries(LIBELLES_COMPTEURS)) {
            if ((menu[cle] ?? 0) > (dernierMenu[cle] ?? 0)) {
                toast().fire({
                    icon: 'info',
                    title: libelle,
                    text: 'Cliquez pour consulter.',
                    didOpen: (element) => element.addEventListener('click', () => router.visit(route(nomRoute))),
                });
            }
        }
    }

    dernierMenu = { ...menu };
}

function traiterPage(page) {
    const { flash, menu, notifications_popup: notifications, auth } = page.props;

    if (flash?.success) {
        notify('success', flash.success);
    }
    if (flash?.error) {
        notify('error', flash.error);
    }

    if (!auth?.user) {
        dernierMenu = null;

        return;
    }

    if (menu) {
        alertesEquipe(menu);
    }
    if (Array.isArray(notifications) && notifications.length) {
        popupNotificationsFidele(notifications);
    }
}

export function installAlerts(initialPage) {
    traiterPage(initialPage);

    router.on('navigate', (event) => traiterPage(event.detail.page));

    router.on('error', (event) => {
        const premiere = Object.values(event.detail?.errors ?? {})[0];
        notify('error', typeof premiere === 'string' && premiere !== '' ? premiere : 'Veuillez corriger les champs signalés.');
    });

    // Panne réseau : sans ce message, l'action semblerait simplement ne rien faire.
    router.on('exception', () => {
        notify('error', 'Impossible de joindre le serveur. Vérifiez votre connexion puis réessayez.');
    });

    // Réponses d'erreur du serveur (session expirée, trop de tentatives, accès refusé, panne).
    router.on('invalid', (event) => {
        const statut = event.detail?.response?.status;
        const messages = {
            403: 'Vous n’avez pas le droit de faire cette action.',
            419: 'Votre session a expiré. Rechargez la page puis réessayez.',
            429: 'Trop de tentatives. Patientez un instant avant de réessayer.',
        };
        const panne = statut >= 500 && !import.meta.env.DEV;

        if (messages[statut] || panne) {
            event.preventDefault();
            notify('error', messages[statut] ?? 'Une erreur est survenue. Réessayez dans un instant.');
        }
    });

    // Confirmation avant toute suppression, quelle que soit la page.
    router.on('before', (event) => {
        const visite = event.detail.visit;

        if (visite.method !== 'delete') {
            return undefined;
        }
        if (suppressionDejaConfirmee) {
            suppressionDejaConfirmee = false;

            return undefined;
        }

        base()
            .fire({
                icon: 'warning',
                title: 'Supprimer cet élément ?',
                text: 'Cette action est irréversible.',
                showCancelButton: true,
                confirmButtonText: 'Oui, supprimer',
                cancelButtonText: 'Annuler',
                confirmButtonColor: '#DC2626',
                focusCancel: true,
            })
            .then((resultat) => {
                if (resultat.isConfirmed) {
                    suppressionConfirmee();
                    router.visit(visite.url.href ?? visite.url, {
                        method: 'delete',
                        data: visite.data,
                        preserveScroll: visite.preserveScroll,
                        preserveState: visite.preserveState,
                        replace: visite.replace,
                    });
                }
            });

        return false;
    });

    // Nouvelles notifications sans recharger la page : sondage léger toutes les 60 s.
    setInterval(() => {
        if (document.visibilityState === 'visible' && router.page?.props?.auth?.user) {
            router.reload({ only: ['menu', 'notifications_popup'], preserveScroll: true, preserveState: true, showProgress: false });
        }
    }, 60000);
}
