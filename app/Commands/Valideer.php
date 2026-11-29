<?php

namespace App\Commands;

use App\Libraries\Vragenlijst;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class Valideer extends BaseCommand
{
    protected $group       = 'Cader';
    protected $name        = 'cader:valideer';
    protected $description = 'Controleert een vragenlijst.json tegen het contract scope-vragenlijst/1.';
    protected $usage       = 'cader:valideer <pad/naar/vragenlijst.json> | --stdin';

    public function run(array $params)
    {
        $pad = $params[0] ?? null;
        if ($pad === '-' || array_key_exists('stdin', $params) || CLI::getOption('stdin') !== null) {
            $json = (string) stream_get_contents(STDIN);
        } else {
            // spark draait vanuit public/; probeer daarom ook relatief aan de projectroot.
            $bestand = $pad !== null && is_file($pad) ? $pad : ROOTPATH . $pad;
            if ($pad === null || ! is_file($bestand)) {
                CLI::error('Geef het pad naar een bestaand JSON-bestand, of gebruik --stdin.');

                return EXIT_ERROR;
            }
            $json = (string) file_get_contents($bestand);
        }

        [$v, $fouten] = Vragenlijst::lees($json);
        if ($v === null) {
            CLI::error('Ongeldig (' . count($fouten) . ' fout' . (count($fouten) === 1 ? '' : 'en') . '):');
            foreach ($fouten as $f) {
                CLI::write('  - ' . $f);
            }

            return EXIT_ERROR;
        }

        CLI::write(sprintf(
            'Geldig: "%s" — %d kadervragen, %d categorieën, %d opties.',
            $v['titel'],
            count($v['kader']),
            count($v['categorieen']),
            Vragenlijst::aantalOpties($v),
        ), 'green');

        return EXIT_SUCCESS;
    }
}
