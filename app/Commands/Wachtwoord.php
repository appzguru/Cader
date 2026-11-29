<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class Wachtwoord extends BaseCommand
{
    protected $group       = 'Cader';
    protected $name        = 'cader:wachtwoord';
    protected $description = 'Zet een nieuw admin-wachtwoord in .env. Zonder argument wordt er een gegenereerd.';
    protected $usage       = 'cader:wachtwoord [nieuw-wachtwoord]';

    public function run(array $params)
    {
        $pw  = $params[0] ?? rtrim(strtr(base64_encode(random_bytes(12)), '+/', 'Ab'), '=');
        $env = ROOTPATH . '.env';
        if (strlen($pw) < 10) {
            CLI::error('Gebruik minstens 10 tekens.');

            return EXIT_ERROR;
        }
        if (! is_file($env)) {
            CLI::error('Geen .env gevonden in ' . ROOTPATH);

            return EXIT_ERROR;
        }

        $regel = "cader.adminPasswordHash = '" . password_hash($pw, PASSWORD_DEFAULT) . "'";
        $tekst = (string) file_get_contents($env);
        $nieuw = preg_replace('/^cader\.adminPasswordHash\s*=.*$/m', $regel, $tekst, 1, $aantal);
        if ($aantal === 0) {
            $nieuw = rtrim($tekst) . PHP_EOL . $regel . PHP_EOL;
        }
        file_put_contents($env, $nieuw);

        CLI::write('Admin-wachtwoord gewijzigd. Nieuw wachtwoord: ' . $pw, 'green');

        return EXIT_SUCCESS;
    }
}
