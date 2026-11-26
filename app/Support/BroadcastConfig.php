<?php

namespace App\Support;

class BroadcastConfig
{
    /**
     * Configuration publique (jamais le secret) transmise au client Echo.
     *
     * @return array{enabled: bool, driver: string, key: string|null, cluster: string|null, host: string|null, port: int|null, scheme: string|null}
     */
    public static function client(): array
    {
        $driver = (string) config('broadcasting.default', 'log');
        $connection = config('broadcasting.connections.'.$driver, []);
        $options = $connection['options'] ?? [];
        $key = $connection['key'] ?? null;

        return [
            'enabled' => filled($key) && in_array($driver, ['pusher', 'reverb'], true),
            'driver' => $driver,
            'key' => $key,
            'cluster' => $options['cluster'] ?? null,
            'host' => $options['host'] ?? null,
            'port' => $options['port'] ?? null,
            'scheme' => $options['scheme'] ?? null,
        ];
    }
}
