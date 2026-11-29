<?php

namespace App\Controllers;

use App\Libraries\Vragenlijst;
use App\Models\UitnodigingModel;
use App\Models\VragenlijstModel;

/**
 * De respondent: opent zijn persoonlijke link, vult in, slaat tussentijds op, stuurt in.
 * Geen account; de link (token) is de toegang.
 */
class Invullen extends BaseController
{
    public function toon(string $token)
    {
        [$u, $v] = $this->laad($token);
        if ($u === null) {
            return $this->response->setStatusCode(404)->setBody(view('invullen/onbekend'));
        }

        if ($u['status'] === 'ingestuurd') {
            return view('invullen/bedankt', ['naam' => $u['naam'], 'v' => $v]);
        }

        $a = json_decode($u['antwoorden'] ?? '', true);

        return view('invullen/formulier', [
            'v'          => $v,
            'naam'       => $u['naam'],
            'antwoorden' => is_array($a) ? array_merge(Vragenlijst::leegAntwoord(), $a) : Vragenlijst::leegAntwoord(),
            'token'      => $token,
            'voorbeeld'  => false,
        ]);
    }

    public function opslaan(string $token)
    {
        return $this->bewaar($token, false);
    }

    public function insturen(string $token)
    {
        return $this->bewaar($token, true);
    }

    private function bewaar(string $token, bool $insturen)
    {
        [$u, $v] = $this->laad($token);
        if ($u === null) {
            return $this->response->setStatusCode(404)->setJSON(['ok' => false, 'melding' => 'Deze link werkt niet (meer).']);
        }
        if ($u['status'] === 'ingestuurd') {
            return $this->response->setStatusCode(409)->setJSON(['ok' => false, 'ingestuurd' => true, 'melding' => 'Je antwoorden zijn al ingestuurd.']);
        }

        $a    = Vragenlijst::schoon($v, $this->request->getJSON(true)['antwoorden'] ?? null);
        $nu   = date('Y-m-d H:i:s');
        $data = ['antwoorden' => json_encode($a, JSON_UNESCAPED_UNICODE), 'opgeslagen' => $nu, 'status' => 'bezig'];

        if ($insturen) {
            $mis = Vragenlijst::ontbreekt($v, $a);
            if ($mis !== []) {
                model(UitnodigingModel::class)->update($u['id'], $data);

                return $this->response->setJSON(['ok' => false, 'ontbreekt' => $mis, 'melding' => 'Er ontbreekt nog iets.']);
            }
            $data['status']     = 'ingestuurd';
            $data['ingestuurd'] = $nu;
        }

        model(UitnodigingModel::class)->update($u['id'], $data);

        return $this->response->setJSON(['ok' => true, 'ingestuurd' => $insturen, 'opgeslagen' => date('H:i', strtotime($nu))]);
    }

    /** @return array{0: array|null, 1: array|null} */
    private function laad(string $token): array
    {
        $u = model(UitnodigingModel::class)->where('token', $token)->first();
        // De kolom-collatie is hoofdletterongevoelig; de link is dat niet.
        if ($u === null || ! hash_equals($u['token'], $token)) {
            return [null, null];
        }
        $rij = model(VragenlijstModel::class)->find($u['vragenlijst_id']);

        return [$u, json_decode($rij['inhoud'], true)];
    }
}
