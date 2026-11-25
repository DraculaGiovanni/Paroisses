<?php

namespace App\Console\Commands;

use Base64Url\Base64Url;
use Illuminate\Console\Command;
use Minishlink\WebPush\VAPID;
use RuntimeException;
use Throwable;

class GenerateVapidKeys extends Command
{
    protected $signature = 'webpush:keys';

    protected $description = 'Génère une paire de clés VAPID pour les notifications Web Push';

    public function handle(): int
    {
        $temporaryConfig = null;

        try {
            $configArgs = [
                'private_key_type' => OPENSSL_KEYTYPE_EC,
                'curve_name' => 'prime256v1',
            ];

            // Sur certains postes Windows, le openssl.cnf utilisé au démarrage de PHP
            // est absent. Une configuration minimale est alors fournie explicitement.
            if (@openssl_pkey_new($configArgs) === false) {
                $temporaryConfig = $this->writeMinimalOpenSslConfig();
                $configArgs['config'] = $temporaryConfig;
            }

            $key = @openssl_pkey_new($configArgs);

            if ($key === false) {
                throw new RuntimeException('OpenSSL n\'a pas pu créer de clé EC P-256.');
            }

            $details = openssl_pkey_get_details($key);

            if ($details === false || ! isset($details['ec']['x'], $details['ec']['y'], $details['ec']['d'])) {
                throw new RuntimeException('Impossible de lire les composants de la clé EC.');
            }

            // Point non compressé (0x04 || X || Y) et scalaire privé, tous deux sur 32 octets.
            $publicKey = "\x04"
                .str_pad($details['ec']['x'], 32, "\x00", STR_PAD_LEFT)
                .str_pad($details['ec']['y'], 32, "\x00", STR_PAD_LEFT);
            $privateKey = str_pad($details['ec']['d'], 32, "\x00", STR_PAD_LEFT);

            $keys = [
                'publicKey' => Base64Url::encode($publicKey),
                'privateKey' => Base64Url::encode($privateKey),
            ];

            // Garantit que le format est accepté par la bibliothèque Web Push.
            VAPID::validate([
                'subject' => 'mailto:vapid-validation@localhost',
                'publicKey' => $keys['publicKey'],
                'privateKey' => $keys['privateKey'],
            ]);
        } catch (Throwable $exception) {
            $this->error('Impossible de générer les clés VAPID : '.$exception->getMessage());

            return self::FAILURE;
        } finally {
            if ($temporaryConfig !== null) {
                @unlink($temporaryConfig);
            }
        }

        $this->info('Clés VAPID générées. Reportez-les dans votre fichier .env :');
        $this->newLine();
        $this->line('WEBPUSH_VAPID_PUBLIC_KEY='.$keys['publicKey']);
        $this->line('WEBPUSH_VAPID_PRIVATE_KEY='.$keys['privateKey']);
        $this->newLine();
        $this->comment('La clé privée ne doit jamais être versionnée ni partagée.');
        $this->comment('Prévoir aussi WEBPUSH_VAPID_SUBJECT=mailto:votre-adresse@exemple.com');
        $this->newLine();
        $this->line('Puis exécutez : php artisan config:clear');

        return self::SUCCESS;
    }

    private function writeMinimalOpenSslConfig(): string
    {
        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'paroisses-openssl-'.bin2hex(random_bytes(8)).'.cnf';

        file_put_contents($path, implode(PHP_EOL, [
            'openssl_conf = openssl_init',
            '',
            '[openssl_init]',
            'providers = provider_sect',
            '',
            '[provider_sect]',
            'default = default_sect',
            '',
            '[default_sect]',
            'activate = 1',
            '',
            '[ req ]',
            'default_bits = 2048',
            'distinguished_name = req_dn',
            'prompt = no',
            '',
            '[ req_dn ]',
            'CN = paroisses',
            '',
        ]));

        return $path;
    }
}
