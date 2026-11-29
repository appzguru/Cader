<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class Projecten extends BaseCommand
{
    protected $group       = 'Cader';
    protected $name        = 'cader:projecten';
    protected $description = 'Toont alle projecten met hun vragenlijsten en de stand van de antwoorden.';

    public function run(array $params)
    {
        $rijen = db_connect()->query(
            'SELECT p.uuid, p.naam, GROUP_CONCAT(DISTINCT v.sleutel ORDER BY v.id SEPARATOR ", ") AS lijsten, COUNT(u.id) AS uitgenodigd,
                    COALESCE(SUM(u.status = "ingestuurd"), 0) AS ingestuurd
             FROM projecten p
             LEFT JOIN vragenlijsten v ON v.project_id = p.id
             LEFT JOIN uitnodigingen u ON u.vragenlijst_id = v.id
             GROUP BY p.id ORDER BY p.id'
        )->getResultArray();

        if ($rijen === []) {
            CLI::write('Nog geen projecten.');

            return EXIT_SUCCESS;
        }

        CLI::table($rijen, ['project-uuid', 'project', 'vragenlijsten', 'uitgenodigd', 'ingestuurd']);

        return EXIT_SUCCESS;
    }
}
