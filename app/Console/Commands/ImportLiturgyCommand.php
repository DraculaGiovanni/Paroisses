<?php

namespace App\Console\Commands;

use App\Services\LiturgyImporter;
use Illuminate\Console\Command;
use InvalidArgumentException;

class ImportLiturgyCommand extends Command
{
    protected $signature = 'liturgy:import {fichier* : Un ou plusieurs JSON générés par tools/romcal}';

    protected $description = 'Importe (ou met à jour) les jours liturgiques depuis un JSON romcal, de façon idempotente';

    public function handle(LiturgyImporter $importer): int
    {
        $status = self::SUCCESS;

        foreach ((array) $this->argument('fichier') as $path) {
            try {
                $count = $importer->importFile((string) $path);
                $this->info("{$path} : {$count} jours importés.");
            } catch (InvalidArgumentException $exception) {
                $this->error("{$path} : {$exception->getMessage()}");
                $status = self::FAILURE;
            }
        }

        return $status;
    }
}
