<?php

namespace App\Controllers\Admin;

use App\Libraries\Vragenlijst;
use App\Models\ProjectModel;
use App\Models\UitnodigingModel;
use App\Models\VragenlijstModel;

class Uitnodigingen extends AdminController
{
    /** Eén naam per regel → één uitnodiging (= unieke link) per naam. */
    public function toevoegen($vragenlijstUuid)
    {
        $lijst = $this->vind(model(VragenlijstModel::class), $vragenlijstUuid);
        $namen = array_values(array_unique(array_filter(array_map(
            static fn ($n) => mb_substr(trim($n), 0, 150),
            preg_split('/\R/', (string) $this->request->getPost('namen')) ?: []
        ), static fn ($n) => $n !== '')));

        if ($namen === []) {
            return $this->terug("/admin/vragenlijsten/{$lijst['uuid']}#uitnodigingen", 'Vul minstens één naam in.', 'fout');
        }

        foreach ($namen as $naam) {
            model(UitnodigingModel::class)->insert([
                'vragenlijst_id' => $lijst['id'],
                'naam'           => $naam,
                'token'          => self::nieuwToken(),
                'status'         => 'open',
            ]);
        }
        model(ProjectModel::class)->raak((int) $lijst['project_id']);

        $n = count($namen);

        return $this->terug("/admin/vragenlijsten/{$lijst['uuid']}#uitnodigingen", $n === 1 ? 'Uitnodiging gemaakt. Kopieer de link en stuur hem op.' : "{$n} uitnodigingen gemaakt. Kopieer de links en stuur ze op.");
    }

    public function toon($uuid)
    {
        $u     = $this->vind(model(UitnodigingModel::class), $uuid);
        $rij   = $this->vindId(model(VragenlijstModel::class), $u['vragenlijst_id']);
        $v     = json_decode($rij['inhoud'], true);

        return view('admin/uitnodigingen/toon', [
            'u'       => $u,
            'rij'     => $rij,
            'project' => $this->vindId(model(ProjectModel::class), $rij['project_id']),
            'v'       => $v,
            'a'       => Vragenlijst::alsAntwoord($v, $u),
        ]);
    }

    public function hernoemen($uuid)
    {
        $u    = $this->vind(model(UitnodigingModel::class), $uuid);
        $naam = mb_substr(trim((string) $this->request->getPost('naam')), 0, 150);
        if ($naam !== '') {
            model(UitnodigingModel::class)->update($u['id'], ['naam' => $naam]);
        }

        return $this->terug($this->lijstUrl($u), 'Naam aangepast.');
    }

    /** Ingestuurd formulier weer openzetten, zodat de respondent kan aanpassen. */
    public function heropenen($uuid)
    {
        $u = $this->vind(model(UitnodigingModel::class), $uuid);
        model(UitnodigingModel::class)->update($u['id'], ['status' => 'bezig', 'ingestuurd' => null]);

        return $this->terug($this->lijstUrl($u), "Het formulier van {$u['naam']} staat weer open. De link werkt weer.");
    }

    public function verwijderen($uuid)
    {
        $u = $this->vind(model(UitnodigingModel::class), $uuid);
        model(UitnodigingModel::class)->delete($u['id']);

        return $this->terug($this->lijstUrl($u), "Uitnodiging van {$u['naam']} verwijderd. De link werkt niet meer.");
    }

    /** 24 tekens uit [A-Za-z0-9]: ruim 140 bits, niet te raden. */
    public static function nieuwToken(): string
    {
        $tekens = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
        do {
            $t = '';
            for ($i = 0; $i < 24; $i++) {
                $t .= $tekens[random_int(0, 61)];
            }
        } while (model(UitnodigingModel::class)->where('token', $t)->countAllResults() > 0);

        return $t;
    }

    private function lijstUrl(array $u): string
    {
        return '/admin/vragenlijsten/' . $this->vindId(model(VragenlijstModel::class), $u['vragenlijst_id'])['uuid'] . '#uitnodigingen';
    }
}
