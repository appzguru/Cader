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
    protected $usage       = 'cader:export <project-id>';

    public function run(array $params)
    {
        $id = (int) ($params[0] ?? 0);
        $export = $id > 0 ? ExportLib::project($id) : null;
        if ($export === null) {
            CLI::error('Project niet gevonden. Zie: php spark cader:projecten');

            return EXIT_ERROR;
        }

        echo ExportLib::json($export), PHP_EOL;

        return EXIT_SUCCESS;
    }
}
