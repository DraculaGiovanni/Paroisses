import { computed, readonly, ref } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { notify } from '@/alerts';

/**
 * Rappels de l'agenda côté navigateur (état partagé par toutes les pages).
 *
 * Le serveur envoie les rappels (cron externe + Web Push) ; ici, un minuteur
 * affiche la bannière et joue l'alarme quand la page est ouverte. Les
 * navigateurs bloquent l'audio avant une interaction : le son n'est donc
 * actif qu'après un clic sur « Activer les sons ». Un message texte est
 * toujours affiché, le son ne remplace jamais l'information.
 */
const CLE_SONS = 'agenda.sons';
const CLE_REGLAGES = 'agenda.sons.reglages';
const CLE_SONNES = 'agenda.rappels.sonnes';
const INTERVALLE_RAFRAICHISSEMENT = 60_000;

const rappels = ref([]);
const maintenant = ref(Date.now());
const sonsPrets = ref(false);
const sonsSouhaites = ref(false);
const erreur = ref(null);

/** Sonneries proposées : [fréquence en Hz, début en secondes] pour chaque note. */
export const SONNERIES = {
    doux: { libelle: 'Doux', description: 'Trois bips arrondis', type: 'sine', duree: 0.35, notes: [[660, 0], [660, 0.45], [660, 0.9]] },
    clair: { libelle: 'Clair', description: 'Quatre bips nets', type: 'triangle', duree: 0.18, notes: [[880, 0], [880, 0.25], [880, 0.5], [880, 0.75]] },
    cloche: { libelle: 'Cloche', description: 'Deux notes qui résonnent', type: 'sine', duree: 1.1, notes: [[523, 0], [784, 0.55]] },
};

function lireReglages() {
    const defaut = { sonnerie: 'doux', volume: 40, vibration: true };

    try {
        const lus = JSON.parse(localStorage.getItem(CLE_REGLAGES) ?? '{}');

        return {
            sonnerie: lus.sonnerie in SONNERIES ? lus.sonnerie : defaut.sonnerie,
            volume: Math.min(100, Math.max(10, Number(lus.volume) || defaut.volume)),
            vibration: lus.vibration !== false,
        };
    } catch {
        return defaut;
    }
}

const reglagesSon = ref(typeof window === 'undefined' ? { sonnerie: 'doux', volume: 40, vibration: true } : lireReglages());

function modifierReglages(changement) {
    reglagesSon.value = { ...reglagesSon.value, ...changement };

    try {
        localStorage.setItem(CLE_REGLAGES, JSON.stringify(reglagesSon.value));
    } catch {
        // Stockage indisponible : le réglage vaut pour cette page seulement.
    }
}

let decalage = 0;
let clients = 0;
let minuteur = null;
let rafraichissement = null;
let contexteAudio = null;
let ecouteursInteraction = false;

function lireSonnes() {
    try {
        return new Set(JSON.parse(sessionStorage.getItem(CLE_SONNES) ?? '[]'));
    } catch {
        return new Set();
    }
}

function memoriserSonne(id) {
    const ids = lireSonnes();
    ids.add(id);
    try {
        sessionStorage.setItem(CLE_SONNES, JSON.stringify([...ids].slice(-100)));
    } catch {
        // Stockage indisponible : au pire l'alarme sonne à nouveau.
    }
}

function horloge() {
    return Date.now() + decalage;
}

/** Joue la sonnerie choisie ; aucun son si l'audio n'a pas été autorisé par un clic. */
function jouerAlarme(sonnerie = reglagesSon.value.sonnerie) {
    if (!contexteAudio || contexteAudio.state !== 'running') {
        return;
    }

    const modele = SONNERIES[sonnerie] ?? SONNERIES.doux;
    const crete = (reglagesSon.value.volume / 100) * 0.4;
    const debut = contexteAudio.currentTime;

    modele.notes.forEach(([frequence, delai]) => {
        const oscillateur = contexteAudio.createOscillator();
        const gain = contexteAudio.createGain();
        oscillateur.type = modele.type;
        oscillateur.frequency.value = frequence;
        gain.gain.setValueAtTime(0.0001, debut + delai);
        gain.gain.exponentialRampToValueAtTime(crete, debut + delai + 0.05);
        gain.gain.exponentialRampToValueAtTime(0.0001, debut + delai + modele.duree);
        oscillateur.connect(gain).connect(contexteAudio.destination);
        oscillateur.start(debut + delai);
        oscillateur.stop(debut + delai + modele.duree + 0.05);
    });
}

/** Aperçu dans les réglages : active l'audio si besoin (le clic de l'utilisateur l'autorise). */
async function tester(sonnerie = reglagesSon.value.sonnerie) {
    if (!contexteAudio || contexteAudio.state !== 'running') {
        const prets = await activerSons(false);

        if (!prets) {
            return false;
        }
    }

    jouerAlarme(sonnerie);

    return true;
}

async function activerSons(avecSon = true) {
    try {
        const Contexte = window.AudioContext || window.webkitAudioContext;
        if (!Contexte) {
            return false;
        }

        contexteAudio ??= new Contexte();
        await contexteAudio.resume();
        sonsPrets.value = contexteAudio.state === 'running';
        sonsSouhaites.value = true;
        localStorage.setItem(CLE_SONS, '1');

        if (avecSon) {
            jouerAlarme();
        }

        return sonsPrets.value;
    } catch {
        return false;
    }
}

function desactiverSons() {
    sonsPrets.value = false;
    sonsSouhaites.value = false;
    localStorage.removeItem(CLE_SONS);
    contexteAudio?.suspend();
}

/** Préférence mémorisée : le premier geste de l'utilisateur relance l'audio. */
function ecouterPremiereInteraction() {
    if (ecouteursInteraction || !sonsSouhaites.value) {
        return;
    }

    ecouteursInteraction = true;
    const reprendre = () => {
        ['pointerdown', 'keydown'].forEach((nom) => window.removeEventListener(nom, reprendre));
        ecouteursInteraction = false;
        activerSons();
    };
    ['pointerdown', 'keydown'].forEach((nom) => window.addEventListener(nom, reprendre, { once: true }));
}

const actifs = computed(() => rappels.value.filter((rappel) => new Date(rappel.declenche_le).getTime() <= maintenant.value));

function verifier() {
    maintenant.value = horloge();
    const sonnes = lireSonnes();

    for (const rappel of actifs.value) {
        if (sonnes.has(rappel.id)) {
            continue;
        }

        memoriserSonne(rappel.id);
        if (maintenant.value - new Date(rappel.declenche_le).getTime() < 120_000) {
            jouerAlarme();
            if (reglagesSon.value.vibration && 'vibrate' in navigator) {
                navigator.vibrate?.([200, 100, 200]);
            }
        }
    }

    planifier();
}

function planifier() {
    clearTimeout(minuteur);

    const prochains = rappels.value
        .map((rappel) => new Date(rappel.declenche_le).getTime() - horloge())
        .filter((delai) => delai > 0);

    if (prochains.length === 0 || clients === 0) {
        return;
    }

    minuteur = setTimeout(verifier, Math.min(Math.min(...prochains) + 50, INTERVALLE_RAFRAICHISSEMENT));
}

async function charger() {
    try {
        const { data } = await window.axios.get(route('agenda.rappels.index'));
        decalage = new Date(data.maintenant).getTime() - Date.now();
        rappels.value = data.rappels;
        erreur.value = null;
        verifier();
    } catch {
        erreur.value = 'Impossible de vérifier vos rappels pour le moment.';
    }
}

async function agir(rappel, action) {
    try {
        await window.axios.post(route(`agenda.rappels.${action}`, rappel.id));
        rappels.value = rappels.value.filter((r) => r.id !== rappel.id);
        notify('success', action === 'reporter' ? 'Rappel reporté de 5 minutes.' : 'Rappel terminé.');
        await charger();
    } catch {
        erreur.value = 'Action impossible pour le moment. Réessayez.';
        notify('error', 'Action impossible pour le moment. Réessayez.');
    }
}

function demarrer() {
    clients += 1;

    if (clients > 1) {
        return;
    }

    sonsSouhaites.value = localStorage.getItem(CLE_SONS) === '1';
    ecouterPremiereInteraction();
    window.addEventListener('rappels:rafraichir', charger);
    rafraichissement = setInterval(charger, INTERVALLE_RAFRAICHISSEMENT);
    charger();
}

function arreter() {
    clients = Math.max(0, clients - 1);

    if (clients > 0) {
        return;
    }

    clearTimeout(minuteur);
    clearInterval(rafraichissement);
    window.removeEventListener('rappels:rafraichir', charger);
}

export function useRappels() {
    const page = usePage();
    const connecte = computed(() => Boolean(page.props.auth?.user));

    return {
        actifs,
        rappels: readonly(rappels),
        sonsPrets: readonly(sonsPrets),
        sonsSouhaites: readonly(sonsSouhaites),
        reglagesSon: readonly(reglagesSon),
        modifierReglages,
        tester,
        erreur: readonly(erreur),
        connecte,
        demarrer: () => connecte.value && demarrer(),
        arreter,
        activerSons,
        desactiverSons,
        rafraichir: charger,
        reporter: (rappel) => agir(rappel, 'reporter'),
        terminer: (rappel) => agir(rappel, 'terminer'),
    };
}
