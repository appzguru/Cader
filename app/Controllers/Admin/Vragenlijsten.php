<?php

namespace App\Controllers\Admin;

use App\Libraries\Vragenlijst;
use App\Models\ProjectModel;
use App\Models\UitnodigingModel;
use App\Models\VragenlijstModel;

class Vragenlijsten extends AdminController
{
    public function nieuw($projectUuid)
    {
        $project = $this->vind(model(ProjectModel::class), $projectUuid);

        return view('admin/vragenlijsten/form', ['project' => $project, 'lijst' => null, 'fouten' => [], 'json' => '']);
    }

    public function opslaan($projectUuid)
    {
        $project = $this->vind(model(ProjectModel::class), $projectUuid);
        [$v, $fouten, $json] = $this->leesVragenlijst();
        if ($v === null) {
            return view('admin/vragenlijsten/form', ['project' => $project, 'lijst' => null, 'fouten' => $fouten ?: ['Upload of plak een vragenlijst.'], 'json' => $json]);
        }

        $id = model(VragenlijstModel::class)->insert([
            'project_id' => $project['id'],
            'sleutel'    => $v['id'],
            'titel'      => $v['titel'],
            'inhoud'     => self::alsJson($v),
        ]);
        model(ProjectModel::class)->raak((int) $project['id']);

        return $this->terug('/admin/vragenlijsten/' . model(VragenlijstModel::class)->find($id)['uuid'], 'Vragenlijst opgeslagen. Bekijk het voorbeeld en maak daarna de uitnodigingen.');
    }

    public function toon($uuid)
    {
        $rij     = $this->vind(model(VragenlijstModel::class), $uuid);
        $project = $this->vindId(model(ProjectModel::class), $rij['project_id']);
        $v       = json_decode($rij['inhoud'], true);
        $uitn    = model(UitnodigingModel::class)->where('vragenlijst_id', $rij['id'])->orderBy('id')->findAll();

        $antwoorden = [];
        foreach ($uitn as $u) {
            $antwoorden[$u['id']] = Vragenlijst::alsAntwoord($v, $u);
        }

        return view('admin/vragenlijsten/toon', [
            'project'       => $project,
            'rij'           => $rij,
            'v'             => $v,
            'uitnodigingen' => $uitn,
            'antwoorden'    => $antwoorden,
        ]);
    }

    public function voorbeeld($uuid)
    {
        $rij = $this->vind(model(VragenlijstModel::class), $uuid);

        return view('invullen/formulier', [
            'v'          => json_decode($rij['inhoud'], true),
            'naam'       => 'Voorbeeld',
            'antwoorden' => Vragenlijst::leegAntwoord(),
            'token'      => null,
            'voorbeeld'  => true,
        ]);
    }

    public function bewerken($uuid)
    {
        $rij = $this->vind(model(VragenlijstModel::class), $uuid);
        if ($this->opSlot($rij)) {
            return $this->terug("/admin/vragenlijsten/{$rij['uuid']}", 'Deze vragenlijst staat op slot: er zijn al uitnodigingen. Maak een nieuwe vragenlijst met een nieuwe id.', 'fout');
        }
        $project = $this->vindId(model(ProjectModel::class), $rij['project_id']);
        $json    = json_encode(json_decode($rij['inhoud'], true), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return view('admin/vragenlijsten/form', ['project' => $project, 'lijst' => $rij, 'fouten' => [], 'json' => $json]);
    }

    public function bijwerken($uuid)
    {
        $rij = $this->vind(model(VragenlijstModel::class), $uuid);
        if ($this->opSlot($rij)) {
            return $this->terug("/admin/vragenlijsten/{$rij['uuid']}", 'Deze vragenlijst staat op slot: er zijn al uitnodigingen.', 'fout');
        }
        $project = $this->vindId(model(ProjectModel::class), $rij['project_id']);
        [$v, $fouten, $json] = $this->leesVragenlijst((int) $rij['id']);
        if ($v === null) {
            return view('admin/vragenlijsten/form', ['project' => $project, 'lijst' => $rij, 'fouten' => $fouten ?: ['Upload of plak een vragenlijst.'], 'json' => $json]);
        }

        model(VragenlijstModel::class)->update($rij['id'], [
            'sleutel' => $v['id'],
            'titel'   => $v['titel'],
            'inhoud'  => self::alsJson($v),
        ]);

        return $this->terug("/admin/vragenlijsten/{$rij['uuid']}", 'Vragenlijst bijgewerkt.');
    }

    public function verwijderen($uuid)
    {
        $rij     = $this->vind(model(VragenlijstModel::class), $uuid);
        $project = $this->vindId(model(ProjectModel::class), $rij['project_id']);
        model(VragenlijstModel::class)->delete($rij['id']);

        return $this->terug("/admin/projecten/{$project['uuid']}", "Vragenlijst \"{$rij['titel']}\" is verwijderd, met alle uitnodigingen en antwoorden.");
    }

    private function opSlot(array $rij): bool
    {
        return model(UitnodigingModel::class)->where('vragenlijst_id', $rij['id'])->countAllResults() > 0;
    }
}
