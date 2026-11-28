/**
 * Chargement de Monaco SANS bundler, uniquement sur la page de l'éditeur.
 * Version épinglée, depuis le seul domaine cdn.jsdelivr.net ; les workers passent par un blob.
 */
export const MONACO_VERSION = '0.52.2';
const BASE = `https://cdn.jsdelivr.net/npm/monaco-editor@${MONACO_VERSION}/min`;

let promesse = null;

export function chargerMonaco() {
  if (window.monaco) {
    return Promise.resolve(window.monaco);
  }

  if (promesse) {
    return promesse;
  }

  promesse = new Promise((resolve, reject) => {
    const script = document.createElement('script');
    script.src = `${BASE}/vs/loader.js`;
    script.async = true;
    script.onerror = () => {
      promesse = null;
      reject(new Error('Monaco n’a pas pu être chargé (réseau ou bloqueur de contenu).'));
    };
    script.onload = () => {
      window.MonacoEnvironment = {
        getWorkerUrl: () => URL.createObjectURL(new Blob(
          [`self.MonacoEnvironment = { baseUrl: '${BASE}/' }; importScripts('${BASE}/vs/base/worker/workerMain.js');`],
          { type: 'text/javascript' },
        )),
      };
      window.require.config({ paths: { vs: `${BASE}/vs` } });
      window.require(['vs/editor/editor.main'], () => resolve(window.monaco), () => {
        promesse = null;
        reject(new Error('Monaco n’a pas pu être chargé (réseau ou bloqueur de contenu).'));
      });
    };
    document.head.appendChild(script);
  });

  return promesse;
}
