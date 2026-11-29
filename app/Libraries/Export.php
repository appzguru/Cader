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
    public static function project(int $projectId): ?array
    {
        $project = model(ProjectModel::class)->find($projectId);
        if ($project === null) {
            return null;
        }

        $lijsten = [];
        foreach (model(VragenlijstModel::class)->where('project_id', $projectId)->orderBy('id')->findAll() as $rij) {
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
            'project'       => ['id' => (int) $project['id'], 'naam' => $project['naam']],
            'vragenlijsten' => $lijsten,
        ];
    }

    public static function json(array $export): string
    {
        return json_encode($export, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }
}
