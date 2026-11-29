<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\Vragenlijst;
use App\Models\VragenlijstModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Model;

abstract class AdminController extends BaseController
{
    protected $helpers = ['form', 'url'];

    /** Haalt een rij op via de uuid uit de URL, of geeft een 404. */
    protected function vind(Model $model, string $uuid): array
    {
        $rij = $model->metUuid($uuid);
        if ($rij === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $rij;
    }

    /** Haalt een rij op via het interne nummer (voor ouders van een rij). */
    protected function vindId(Model $model, int|string $id): array
    {
        $rij = $model->find((int) $id);
        if ($rij === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $rij;
    }

    protected function terug(string $url, string $melding, string $soort = 'ok')
    {
        return redirect()->to($url)->with('melding', ['soort' => $soort, 'tekst' => $melding]);
    }

    /**
     * Leest de geüploade of geplakte vragenlijst-JSON. Een bestand gaat voor.
     * Controleert ook dat de id nog niet in Cader voorkomt.
     *
     * @return array{0: array|null, 1: list<string>, 2: string} [vragenlijst|null, fouten, ruwe json]
     */
    protected function leesVragenlijst(?int $eigenId = null): array
    {
        $json    = (string) $this->request->getPost('json');
        $bestand = $this->request->getFile('bestand');
        if ($bestand !== null && $bestand->isValid() && $bestand->getSize() > 0) {
            if ($bestand->getSize() > 2_000_000) {
                return [null, ['Het bestand is groter dan 2 MB.'], ''];
            }
            $json = (string) file_get_contents($bestand->getTempName());
        }
        if (trim($json) === '') {
            return [null, [], ''];
        }

        [$v, $fouten] = Vragenlijst::lees($json);
        if ($v !== null) {
            $dubbel = model(VragenlijstModel::class)->where('sleutel', $v['id']);
            if ($eigenId !== null) {
                $dubbel->where('id !=', $eigenId);
            }
            if ($dubbel->countAllResults() > 0) {
                return [null, ["Er bestaat in Cader al een vragenlijst met id \"{$v['id']}\". Geef een nieuwe versie een nieuwe id, bv. \"{$v['id']}-2\"."], $json];
            }
        }

        return [$v, $fouten, $json];
    }

    protected static function alsJson(array $v): string
    {
        return json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
