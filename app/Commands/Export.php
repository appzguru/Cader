<?php

namespace App\Commands;

use App\Libraries\Export as ExportLib;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class Export extends BaseCommand
{
    protected $group       = 'Cader';
    protected $name        = 'cader:export';
    protected $description = 'Schrijft alle antwoorden van een project als JSON (scope-export/1) naar stdout.';
    protected $usage       = 'cader:export <vragenlijst-id | project-uuid> --no-header';

    public function run(array $params)
    {
        $sleutel = trim((string) ($params[0] ?? ''));
        $export  = $sleutel !== '' ? ExportLib::zoek($sleutel) : null;
        if ($export === null) {
            CLI::error('Geen vragenlijst of project gevonden met "' . $sleutel . '". Zie: php spark cader:projecten');

            return EXIT_ERROR;
        }

        echo ExportLib::json($export), PHP_EOL;

        return EXIT_SUCCESS;
    }
}
