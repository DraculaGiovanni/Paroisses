import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

/**
 * Client temps réel abstraction : Pusher et Reverb partagent le même
 * protocole côté navigateur. Chargé dynamiquement uniquement si configuré.
 */
export function creerEcho(configuration) {
    if (!configuration?.enabled || !configuration.key) {
        return null;
    }

    const options = {
        broadcaster: 'pusher',
        Pusher,
        key: configuration.key,
        forceTLS: true,
        encrypted: true,
        disableStats: true,
    };

    if (configuration.host) {
        options.host = configuration.host;
        options.wssHost = configuration.host;
        options.port = configuration.port || 443;
        options.scheme = configuration.scheme || 'https';
    } else if (configuration.cluster) {
        options.cluster = configuration.cluster;
    }

    return new Echo(options);
}
