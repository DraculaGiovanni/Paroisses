<?php

namespace App\Console\Commands;

use App\Services\SuiviUtilisation;
use Illuminate\Console\Command;

class PurgerStatistiques extends Command
{
    protected $signature = 'statistiques:purger';

    protected $description = 'Supprime les statistiques d\'utilisation plus anciennes que la durée de conservation';

    public function handle(SuiviUtilisation $suivi): int
    {
        $this->info($suivi->purger().' ligne(s) supprimée(s).');

        return self::SUCCESS;
    }
}
