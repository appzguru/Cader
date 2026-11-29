<?php

namespace App\Libraries;

use App\Models\ProjectModel;
use App\Models\UitnodigingModel;
use App\Models\VragenlijstModel;

/**
 * Bouwt de export `scope-export/1` van één project (zie docs/contract.md).
 * Gebruikt door de downloadknop in de admin en door `php spark cader:export`.
 */
final class Export
{
    /**
     * Zoekt op project-uuid of op de id van een vragenlijst (zoals in vragenlijst.json).
     * Bij een vragenlijst-id bevat de export alleen die ene vragenlijst.
     */
    public static function zoek(string $sleutel): ?array
    {
        $project = model(ProjectModel::class)->metUuid($sleutel);
        if ($project !== null) {
            return self::project((int) $project['id']);
        }
        $lijst = model(VragenlijstModel::class)->where('sleutel', $sleutel)->first();

        return $lijst === null ? null : self::project((int) $lijst['project_id'], (int) $lijst['id']);
    }

    public static function project(int $projectId, ?int $alleenLijst = null): ?array
    {
        $project = model(ProjectModel::class)->find($projectId);
        if ($project === null) {
            return null;
        }

        $q = model(VragenlijstModel::class)->where('project_id', $projectId)->orderBy('id');
        if ($alleenLijst !== null) {
            $q->where('id', $alleenLijst);
        }

        $lijsten = [];
        foreach ($q->findAll() as $rij) {
            $v           = json_decode($rij['inhoud'], true);
            $antwoorden  = [];
            foreach (model(UitnodigingModel::class)->where('vragenlijst_id', $rij['id'])->orderBy('id')->findAll() as $u) {
                $antwoorden[] = Vragenlijst::alsAntwoord($v, $u);
            }
            $lijsten[] = ['vragenlijst' => $v, 'antwoorden' => $antwoorden];
        }

        return [
            'schema'        => Vragenlijst::SCHEMA_EXPORT,
            'geexporteerd'  => (new \DateTimeImmutable('now', new \DateTimeZone(config('App')->appTimezone)))->format(DATE_ATOM),
            'project'       => ['id' => $project['uuid'], 'naam' => $project['naam'], 'omschrijving' => $project['omschrijving']],
            'vragenlijsten' => $lijsten,
        ];
    }

    public static function json(array $export): string
    {
        return json_encode($export, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }
}
