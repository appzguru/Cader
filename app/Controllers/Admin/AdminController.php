<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Model;

abstract class AdminController extends BaseController
{
    protected $helpers = ['form', 'url'];

    /** Haalt een rij op of geeft een 404. */
    protected function vind(Model $model, int|string $id): array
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
}
