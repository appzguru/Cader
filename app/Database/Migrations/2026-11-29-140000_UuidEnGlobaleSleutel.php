<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * - Elke projecten/vragenlijsten/uitnodigingen-rij krijgt een uuid; die staat in de URL's
 *   in plaats van het oplopende nummer. Het nummer blijft de interne sleutel (FK's).
 * - De id van een vragenlijst (`sleutel`) wordt uniek binnen heel Cader, zodat de skill
 *   antwoorden kan ophalen met alleen die id.
 */
class UuidEnGlobaleSleutel extends Migration
{
    private const TABELLEN = ['projecten', 'vragenlijsten', 'uitnodigingen'];

    public function up(): void
    {
        foreach (self::TABELLEN as $tabel) {
            $this->forge->addColumn($tabel, [
                'uuid' => ['type' => 'CHAR', 'constraint' => 36, 'null' => true, 'after' => 'id'],
            ]);
            foreach ($this->db->table($tabel)->select('id')->get()->getResultArray() as $rij) {
                $this->db->table($tabel)->where('id', $rij['id'])->update(['uuid' => uuid_v4()]);
            }
            $this->forge->modifyColumn($tabel, [
                'uuid' => ['name' => 'uuid', 'type' => 'CHAR', 'constraint' => 36, 'null' => false],
            ]);
            $this->db->query("ALTER TABLE `{$tabel}` ADD UNIQUE KEY `{$tabel}_uuid` (`uuid`)");
        }

        // (project_id, sleutel) → sleutel alleen. De FK op project_id gebruikt de oude index,
        // dus eerst een eigen index op project_id.
        $this->db->query('ALTER TABLE `vragenlijsten` ADD KEY `vragenlijsten_project_id` (`project_id`)');
        $oud = $this->db->query(
            "SELECT DISTINCT INDEX_NAME FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'vragenlijsten'
               AND COLUMN_NAME = 'sleutel' AND NON_UNIQUE = 0"
        )->getResultArray();
        foreach ($oud as $index) {
            $this->db->query('ALTER TABLE `vragenlijsten` DROP INDEX `' . $index['INDEX_NAME'] . '`');
        }
        $this->db->query('ALTER TABLE `vragenlijsten` ADD UNIQUE KEY `vragenlijsten_sleutel` (`sleutel`)');
    }

    public function down(): void
    {
        $this->db->query('ALTER TABLE `vragenlijsten` DROP INDEX `vragenlijsten_sleutel`');
        $this->db->query('ALTER TABLE `vragenlijsten` ADD UNIQUE KEY `project_id_sleutel` (`project_id`, `sleutel`)');
        $this->db->query('ALTER TABLE `vragenlijsten` DROP INDEX `vragenlijsten_project_id`');
        foreach (self::TABELLEN as $tabel) {
            $this->forge->dropColumn($tabel, 'uuid');
        }
    }
}
