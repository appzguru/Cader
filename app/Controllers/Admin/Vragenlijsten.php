<?php

namespace App\Controllers\Admin;

use App\Libraries\Vragenlijst;
use App\Models\ProjectModel;
use App\Models\UitnodigingModel;
use App\Models\VragenlijstModel;

class Vragenlijsten extends AdminController
{
    public function nieuw($projectId)
    {
        $project = $this->vind(model(ProjectModel::class), $projectId);

        return view('admin/vragenlijsten/form', ['project' => $project, 'lijst' => null, 'fouten' => [], 'json' => '']);
    }

    public function opslaan($projectId)
    {
        $project = $this->vind(model(ProjectModel::class), $projectId);
        [$v, $fouten, $json] = $this->leesInvoer((int) $project['id']);
        if ($v === null) {
            return view('admin/vragenlijsten/form', ['project' => $project, 'lijst' => null, 'fouten' => $fouten, 'json' => $json]);
        }

        $id = model(VragenlijstModel::class)->insert([
            'project_id' => $project['id'],
            'sleutel'    => $v['id'],
            'titel'      => $v['titel'],
            'inhoud'     => json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);
        model(ProjectModel::class)->raak((int) $project['id']);

        return $this->terug("/admin/vragenlijsten/{$id}", 'Vragenlijst opgeslagen. Bekijk het voorbeeld en maak daarna de uitnodigingen.');
    }

    public function toon($id)
    {
        $rij     = $this->vind(model(VragenlijstModel::class), $id);
        $project = $this->vind(model(ProjectModel::class), $rij['project_id']);
        $v       = json_decode($rij['inhoud'], true);
        $uitn    = model(UitnodigingModel::class)->where('vragenlijst_id', $rij['id'])->orderBy('id')->findAll();

        $antwoorden = [];
        foreach ($uitn as $u) {
            $antwoorden[$u['id']] = Vragenlijst::alsAntwoord($v, $u);
        }

        return view('admin/vragenlijsten/toon', [
            'project'     => $project,
            'rij'         => $rij,
            'v'           => $v,
            'uitnodigingen' => $uitn,
            'antwoorden'  => $antwoorden,
        ]);
    }

    public function voorbeeld($id)
    {
        $rij = $this->vind(model(VragenlijstModel::class), $id);

        return view('invullen/formulier', [
            'v'          => json_decode($rij['inhoud'], true),
            'naam'       => 'Voorbeeld',
            'antwoorden' => Vragenlijst::leegAntwoord(),
            'token'      => null,
            'voorbeeld'  => true,
        ]);
    }

    public function bewerken($id)
    {
        $rij = $this->vind(model(VragenlijstModel::class), $id);
        if ($this->opSlot($rij)) {
            return $this->terug("/admin/vragenlijsten/{$rij['id']}", 'Deze vragenlijst staat op slot: er zijn al uitnodigingen. Maak een nieuwe vragenlijst met een nieuwe id.', 'fout');
        }
        $project = $this->vind(model(ProjectModel::class), $rij['project_id']);
        $json    = json_encode(json_decode($rij['inhoud'], true), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return view('admin/vragenlijsten/form', ['project' => $project, 'lijst' => $rij, 'fouten' => [], 'json' => $json]);
    }

    public function bijwerken($id)
    {
        $rij = $this->vind(model(VragenlijstModel::class), $id);
        if ($this->opSlot($rij)) {
            return $this->terug("/admin/vragenlijsten/{$rij['id']}", 'Deze vragenlijst staat op slot: er zijn al uitnodigingen.', 'fout');
        }
        $project = $this->vind(model(ProjectModel::class), $rij['project_id']);
        [$v, $fouten, $json] = $this->leesInvoer((int) $project['id'], (int) $rij['id']);
        if ($v === null) {
            return view('admin/vragenlijsten/form', ['project' => $project, 'lijst' => $rij, 'fouten' => $fouten, 'json' => $json]);
        }

        model(VragenlijstModel::class)->update($rij['id'], [
            'sleutel' => $v['id'],
            'titel'   => $v['titel'],
            'inhoud'  => json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);

        return $this->terug("/admin/vragenlijsten/{$rij['id']}", 'Vragenlijst bijgewerkt.');
    }

    public function verwijderen($id)
    {
        $rij = $this->vind(model(VragenlijstModel::class), $id);
        model(VragenlijstModel::class)->delete($rij['id']);

        return $this->terug("/admin/projecten/{$rij['project_id']}", "Vragenlijst \"{$rij['titel']}\" is verwijderd, met alle uitnodigingen en antwoorden.");
    }

    private function opSlot(array $rij): bool
    {
        return model(UitnodigingModel::class)->where('vragenlijst_id', $rij['id'])->countAllResults() > 0;
    }

    /**
     * Leest de geüploade of geplakte JSON. Een bestand gaat voor.
     *
     * @return array{0: array|null, 1: list<string>, 2: string}
     */
    private function leesInvoer(int $projectId, ?int $eigenId = null): array
    {
        $json    = (string) $this->request->getPost('json');
        $bestand = $this->request->getFile('bestand');
        if ($bestand !== null && $bestand->isValid() && $bestand->getSize() > 0) {
            if ($bestand->getSize() > 2_000_000) {
                return [null, ['Het bestand is groter dan 2 MB.'], ''];
            }
            $json = (string) file_get_contents($bestand->getTempName());
        }

        [$v, $fouten] = Vragenlijst::lees($json);
        if ($v !== null) {
            $dubbel = model(VragenlijstModel::class)->where('project_id', $projectId)->where('sleutel', $v['id']);
            if ($eigenId !== null) {
                $dubbel->where('id !=', $eigenId);
            }
            if ($dubbel->countAllResults() > 0) {
                return [null, ["Dit project heeft al een vragenlijst met id \"{$v['id']}\". Geef een nieuwe versie een nieuwe id, bv. \"{$v['id']}-2\"."], $json];
            }
        }

        return [$v, $fouten, $json];
    }
}
