<?php

namespace App\Controllers\Admin;

use App\Libraries\Export;
use App\Libraries\Vragenlijst;
use App\Models\ProjectModel;
use App\Models\VragenlijstModel;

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
        return view('admin/projecten/nieuw', ['fouten' => [], 'json' => '']);
    }

    /**
     * Nieuw project. Met vragenlijst-JSON: project + vragenlijst in één keer, naam en
     * omschrijving uit de JSON. Zonder JSON: een leeg project met alleen een naam.
     */
    public function opslaan()
    {
        [$v, $fouten, $json] = $this->leesVragenlijst();

        if ($json === '' && $fouten === []) {
            $naam = trim((string) $this->request->getPost('naam'));
            if ($naam === '') {
                return view('admin/projecten/nieuw', ['fouten' => ['Upload of plak een vragenlijst, of geef een naam voor een leeg project.'], 'json' => '']);
            }
            $id = model(ProjectModel::class)->insert(['naam' => mb_substr($naam, 0, 150), 'omschrijving' => null]);

            return $this->terug('/admin/projecten/' . model(ProjectModel::class)->find($id)['uuid'], 'Leeg project aangemaakt.');
        }

        if ($v === null) {
            return view('admin/projecten/nieuw', ['fouten' => $fouten, 'json' => $json]);
        }

        $db = db_connect();
        $db->transStart();
        $projectId = model(ProjectModel::class)->insert(Vragenlijst::projectGegevens($v));
        $lijstId   = model(VragenlijstModel::class)->insert([
            'project_id' => $projectId,
            'sleutel'    => $v['id'],
            'titel'      => $v['titel'],
            'inhoud'     => self::alsJson($v),
        ]);
        $db->transComplete();

        $lijst = model(VragenlijstModel::class)->find($lijstId);

        return $this->terug('/admin/vragenlijsten/' . $lijst['uuid'], 'Project aangemaakt met de vragenlijst. Bekijk het voorbeeld en maak daarna de uitnodigingen.');
    }

    public function toon($uuid)
    {
        $project = $this->vind(model(ProjectModel::class), $uuid);
        $lijsten = db_connect()->query(
            'SELECT v.uuid, v.sleutel, v.titel, v.aangemaakt, COUNT(u.id) AS uitgenodigd,
                    COALESCE(SUM(u.status = "ingestuurd"), 0) AS ingestuurd,
                    COALESCE(SUM(u.status = "bezig"), 0) AS bezig
             FROM vragenlijsten v
             LEFT JOIN uitnodigingen u ON u.vragenlijst_id = v.id
             WHERE v.project_id = ? GROUP BY v.id ORDER BY v.id',
            [$project['id']]
        )->getResultArray();

        return view('admin/projecten/toon', ['project' => $project, 'lijsten' => $lijsten]);
    }

    public function bewerken($uuid)
    {
        return view('admin/projecten/form', ['project' => $this->vind(model(ProjectModel::class), $uuid)]);
    }

    public function bijwerken($uuid)
    {
        $project = $this->vind(model(ProjectModel::class), $uuid);
        $naam    = trim((string) $this->request->getPost('naam'));
        if ($naam === '') {
            return redirect()->back()->withInput()->with('melding', ['soort' => 'fout', 'tekst' => 'Geef het project een naam.']);
        }
        $oms = trim((string) $this->request->getPost('omschrijving'));
        model(ProjectModel::class)->update($project['id'], ['naam' => mb_substr($naam, 0, 150), 'omschrijving' => $oms === '' ? null : $oms]);

        return $this->terug("/admin/projecten/{$project['uuid']}", 'Project bijgewerkt.');
    }

    public function verwijderen($uuid)
    {
        $project = $this->vind(model(ProjectModel::class), $uuid);
        model(ProjectModel::class)->delete($project['id']);

        return $this->terug('/admin', "Project \"{$project['naam']}\" is verwijderd, met alle vragenlijsten en antwoorden.");
    }

    public function export($uuid)
    {
        $project = $this->vind(model(ProjectModel::class), $uuid);
        $naam    = 'cader-' . url_title($project['naam'], '-', true) . '-' . date('Ymd-Hi') . '.json';

        return $this->response->download($naam, Export::json(Export::project((int) $project['id'])))
            ->setContentType('application/json');
    }
}
