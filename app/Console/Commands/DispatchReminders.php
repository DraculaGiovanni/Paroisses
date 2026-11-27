<?php

namespace App\Console\Commands;

use App\Services\RappelService;
use Illuminate\Console\Command;

class DispatchReminders extends Command
{
    protected $signature = 'reminders:dispatch';

    protected $description = 'Envoie les rappels dus (et rattrape ceux des 10 dernières minutes), sans doublon';

    public function handle(RappelService $service): int
    {
        $resultat = $service->envoyerRappelsDus();

        if ($resultat['verrouille']) {
            $this->warn('Une autre exécution est déjà en cours.');

            return self::SUCCESS;
        }

        $this->info("Rappels envoyés : {$resultat['envoyes']} (ignorés : {$resultat['ignores']}).");

        return self::SUCCESS;
    }
}
