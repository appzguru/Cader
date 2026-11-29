<?php

namespace App\Controllers\Admin;

use App\Libraries\Export;
use App\Models\ProjectModel;

class Projecten extends AdminController
{
    public function index()
    {
        $projecten = db_connect()->query(
            'SELECT p.*, COUNT(DISTINCT v.id) AS lijsten, COUNT(u.id) AS uitgenodigd,
                    COALESCE(SUM(u.status = "ingestuurd"), 0) AS ingestuurd
             FROM projecten p
             LEFT JOIN vragenlijsten v ON v.project_id = p.id
             LEFT JOIN uitnodigingen u ON u.vragenlijst_id = v.id
             GROUP BY p.id ORDER BY p.gewijzigd DESC'
        )->getResultArray();

        return view('admin/projecten/index', ['projecten' => $projecten]);
    }

    public function nieuw()
    {
        return view('admin/projecten/form', ['project' => null]);
    }

    public function opslaan()
    {
        $data = $this->gegevens();
        if ($data === null) {
            return redirect()->back()->withInput()->with('melding', ['soort' => 'fout', 'tekst' => 'Geef het project een naam.']);
        }
        $id = model(ProjectModel::class)->insert($data);

        return $this->terug("/admin/projecten/{$id}", 'Project aangemaakt. Voeg nu een vragenlijst toe.');
    }

    public function toon($id)
    {
        $project = $this->vind(model(ProjectModel::class), $id);
        $lijsten = db_connect()->query(
            'SELECT v.id, v.sleutel, v.titel, v.aangemaakt, COUNT(u.id) AS uitgenodigd,
                    COALESCE(SUM(u.status = "ingestuurd"), 0) AS ingestuurd,
                    COALESCE(SUM(u.status = "bezig"), 0) AS bezig
             FROM vragenlijsten v
             LEFT JOIN uitnodigingen u ON u.vragenlijst_id = v.id
             WHERE v.project_id = ? GROUP BY v.id ORDER BY v.id',
            [$project['id']]
        )->getResultArray();

        return view('admin/projecten/toon', ['project' => $project, 'lijsten' => $lijsten]);
    }

    public function bewerken($id)
    {
        return view('admin/projecten/form', ['project' => $this->vind(model(ProjectModel::class), $id)]);
    }

    public function bijwerken($id)
    {
        $project = $this->vind(model(ProjectModel::class), $id);
        $data    = $this->gegevens();
        if ($data === null) {
            return redirect()->back()->withInput()->with('melding', ['soort' => 'fout', 'tekst' => 'Geef het project een naam.']);
        }
        model(ProjectModel::class)->update($project['id'], $data);

        return $this->terug("/admin/projecten/{$project['id']}", 'Project bijgewerkt.');
    }

    public function verwijderen($id)
    {
        $project = $this->vind(model(ProjectModel::class), $id);
        model(ProjectModel::class)->delete($project['id']);

        return $this->terug('/admin', "Project \"{$project['naam']}\" is verwijderd, met alle vragenlijsten en antwoorden.");
    }

    public function export($id)
    {
        $project = $this->vind(model(ProjectModel::class), $id);
        $naam    = 'cader-project-' . $project['id'] . '-' . date('Ymd-Hi') . '.json';

        return $this->response->download($naam, Export::json(Export::project((int) $project['id'])))
            ->setContentType('application/json');
    }

    private function gegevens(): ?array
    {
        $naam = trim((string) $this->request->getPost('naam'));
        if ($naam === '') {
            return null;
        }
        $oms = trim((string) $this->request->getPost('omschrijving'));

        return ['naam' => mb_substr($naam, 0, 150), 'omschrijving' => $oms === '' ? null : $oms];
    }
}
