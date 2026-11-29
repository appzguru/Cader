<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Datamodel van Cader v1.
 *
 * projecten  1─n  vragenlijsten  1─n  uitnodigingen
 *
 * Een uitnodiging is één respondent: naam + unieke link (token). De antwoorden
 * staan als JSON in de uitnodiging zelf (scope-antwoorden/1 zonder metadata).
 * Verwijderen cascadeert: project weg = vragenlijsten en uitnodigingen weg.
 */
class CreateCaderTables extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'           => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'naam'         => ['type' => 'VARCHAR', 'constraint' => 150],
            'omschrijving' => ['type' => 'TEXT', 'null' => true],
            'aangemaakt'   => ['type' => 'DATETIME'],
            'gewijzigd'    => ['type' => 'DATETIME'],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->createTable('projecten', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'project_id' => ['type' => 'INT', 'unsigned' => true],
            'sleutel'    => ['type' => 'VARCHAR', 'constraint' => 100],
            'titel'      => ['type' => 'VARCHAR', 'constraint' => 200],
            'inhoud'     => ['type' => 'MEDIUMTEXT'],
            'aangemaakt' => ['type' => 'DATETIME'],
            'gewijzigd'  => ['type' => 'DATETIME'],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey(['project_id', 'sleutel']);
        $this->forge->addForeignKey('project_id', 'projecten', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('vragenlijsten', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'             => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'vragenlijst_id' => ['type' => 'INT', 'unsigned' => true],
            'naam'           => ['type' => 'VARCHAR', 'constraint' => 150],
            'token'          => ['type' => 'CHAR', 'constraint' => 24],
            'status'         => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'open'],
            'antwoorden'     => ['type' => 'MEDIUMTEXT', 'null' => true],
            'opgeslagen'     => ['type' => 'DATETIME', 'null' => true],
            'ingestuurd'     => ['type' => 'DATETIME', 'null' => true],
            'aangemaakt'     => ['type' => 'DATETIME'],
            'gewijzigd'      => ['type' => 'DATETIME'],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('token');
        $this->forge->addForeignKey('vragenlijst_id', 'vragenlijsten', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('uitnodigingen', true, ['ENGINE' => 'InnoDB']);
    }

    public function down(): void
    {
        $this->forge->dropTable('uitnodigingen', true);
        $this->forge->dropTable('vragenlijsten', true);
        $this->forge->dropTable('projecten', true);
    }
}
