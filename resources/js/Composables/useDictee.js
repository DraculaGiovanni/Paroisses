import { computed, onBeforeUnmount, ref } from 'vue';

/**
 * Dictée vocale : le navigateur transcrit la voix en texte, que la personne relit et
 * corrige avant d'envoyer. Aucun enregistrement audio n'est conservé par l'application.
 *
 * Disponible sur Chrome, Edge, Safari et Chrome pour Android (connexion internet requise,
 * la transcription est faite par le service du navigateur). Absent de Firefox.
 *
 * @param {(texte: string) => void} ajouterTexte appelé avec chaque morceau de phrase terminé
 */
export function useDictee(ajouterTexte) {
  const Reconnaissance = typeof window !== 'undefined'
    ? (window.SpeechRecognition || window.webkitSpeechRecognition)
    : null;

  const supportee = computed(() => Reconnaissance !== null);
  const enCours = ref(false);
  const provisoire = ref('');
  const erreur = ref('');

  let reconnaissance = null;

  const MESSAGES = {
    'not-allowed': 'Le micro est bloqué : autorisez-le dans votre navigateur pour dicter.',
    'service-not-allowed': 'Le micro est bloqué : autorisez-le dans votre navigateur pour dicter.',
    'no-speech': 'Aucune voix détectée. Réessayez en parlant près du micro.',
    'audio-capture': 'Aucun micro détecté sur cet appareil.',
    network: 'La dictée demande une connexion internet.',
  };

  function demarrer() {
    if (!Reconnaissance || enCours.value) {
      return;
    }

    erreur.value = '';
    provisoire.value = '';

    reconnaissance = new Reconnaissance();
    reconnaissance.lang = 'fr-FR';
    reconnaissance.continuous = true;
    reconnaissance.interimResults = true;

    reconnaissance.onresult = (evenement) => {
      let interim = '';

      for (let i = evenement.resultIndex; i < evenement.results.length; i += 1) {
        const resultat = evenement.results[i];
        const texte = resultat[0].transcript.trim();

        if (resultat.isFinal) {
          if (texte) {
            ajouterTexte(texte);
          }
        } else {
          interim += `${texte} `;
        }
      }

      provisoire.value = interim.trim();
    };

    reconnaissance.onerror = (evenement) => {
      erreur.value = MESSAGES[evenement.error] ?? 'La dictée a été interrompue. Vous pouvez écrire le texte à la main.';
    };

    reconnaissance.onend = () => {
      enCours.value = false;
      provisoire.value = '';
    };

    try {
      reconnaissance.start();
      enCours.value = true;
    } catch {
      erreur.value = 'La dictée n’a pas pu démarrer.';
    }
  }

  function arreter() {
    reconnaissance?.stop();
  }

  onBeforeUnmount(() => {
    if (reconnaissance) {
      reconnaissance.onend = null;
      reconnaissance.abort();
    }
  });

  return { supportee, enCours, provisoire, erreur, demarrer, arreter };
}
