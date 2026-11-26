import { onBeforeUnmount, ref } from 'vue';

/**
 * Enregistrement d'un message vocal dans le navigateur (MediaRecorder).
 * Nécessite HTTPS (ou localhost) et l'autorisation du micro.
 * `arreter()` renvoie { fichier, duree } ; `onLimite` reçoit ce même résultat
 * quand la durée maximale est atteinte.
 */
export function useAudioRecorder({ dureeMax = 300, onLimite = null } = {}) {
    const enregistrement = ref(false);
    const secondes = ref(0);
    const erreur = ref('');

    const disponible = typeof navigator !== 'undefined'
        && Boolean(navigator.mediaDevices?.getUserMedia)
        && typeof MediaRecorder !== 'undefined';

    let recorder = null;
    let flux = null;
    let morceaux = [];
    let minuteur = null;
    let debut = 0;

    function typeMime() {
        const candidats = ['audio/webm;codecs=opus', 'audio/webm', 'audio/mp4', 'audio/ogg;codecs=opus'];

        return candidats.find((type) => MediaRecorder.isTypeSupported(type)) ?? '';
    }

    function extension(mime) {
        if (mime.includes('mp4')) return 'm4a';
        if (mime.includes('ogg')) return 'ogg';

        return 'webm';
    }

    function liberer() {
        clearInterval(minuteur);
        minuteur = null;
        flux?.getTracks().forEach((piste) => piste.stop());
        flux = null;
        recorder = null;
        enregistrement.value = false;
    }

    async function demarrer() {
        erreur.value = '';

        if (!disponible) {
            erreur.value = 'L’enregistrement vocal n’est pas disponible sur cet appareil ou ce navigateur (il faut une connexion sécurisée HTTPS).';

            return false;
        }

        try {
            flux = await navigator.mediaDevices.getUserMedia({ audio: true });
        } catch {
            erreur.value = 'Autorisez l’accès au micro pour enregistrer un message vocal.';

            return false;
        }

        morceaux = [];
        const mime = typeMime();
        recorder = new MediaRecorder(flux, mime ? { mimeType: mime } : undefined);
        recorder.ondataavailable = (evenement) => {
            if (evenement.data.size > 0) morceaux.push(evenement.data);
        };
        recorder.start();

        debut = Date.now();
        secondes.value = 0;
        enregistrement.value = true;
        minuteur = setInterval(async () => {
            secondes.value = Math.round((Date.now() - debut) / 1000);

            if (secondes.value >= dureeMax) {
                const resultat = await arreter();
                if (resultat && onLimite) onLimite(resultat);
            }
        }, 250);

        return true;
    }

    function arreter() {
        return new Promise((resolve) => {
            if (!recorder || recorder.state === 'inactive') {
                liberer();
                resolve(null);

                return;
            }

            const duree = Math.max(1, Math.round((Date.now() - debut) / 1000));
            const mime = recorder.mimeType || 'audio/webm';

            recorder.onstop = () => {
                const blob = new Blob(morceaux, { type: mime });
                liberer();
                resolve(blob.size > 0
                    ? { fichier: new File([blob], `vocal-${Date.now()}.${extension(mime)}`, { type: mime }), duree }
                    : null);
            };
            recorder.stop();
        });
    }

    function annuler() {
        if (recorder && recorder.state !== 'inactive') {
            recorder.onstop = null;
            recorder.stop();
        }
        morceaux = [];
        liberer();
    }

    onBeforeUnmount(annuler);

    return { disponible, enregistrement, secondes, erreur, demarrer, arreter, annuler };
}
