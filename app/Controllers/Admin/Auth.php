<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class Auth extends BaseController
{
    public function login()
    {
        if (session('admin') === true) {
            return redirect()->to('/admin');
        }

        return view('admin/login', ['fout' => session()->getFlashdata('fout')]);
    }

    public function inloggen()
    {
        // Maximaal 5 pogingen per minuut per IP.
        $sleutel = 'login-' . md5((string) $this->request->getIPAddress());
        if (service('throttler')->check($sleutel, 5, MINUTE) === false) {
            return redirect()->to('/admin/login')->with('fout', 'Te veel pogingen. Wacht een minuut.');
        }

        $email = strtolower(trim((string) $this->request->getPost('email')));
        $pw    = (string) $this->request->getPost('wachtwoord');
        $hash  = (string) env('cader.adminPasswordHash', '');
        $ok    = $hash !== ''
            && hash_equals(strtolower((string) env('cader.adminEmail', '')), $email)
            && password_verify($pw, $hash);

        if (! $ok) {
            return redirect()->to('/admin/login')->with('fout', 'E-mail of wachtwoord klopt niet.');
        }

        session()->regenerate(true);
        session()->set('admin', true);

        return redirect()->to('/admin');
    }

    public function uitloggen()
    {
        session()->destroy();

        return redirect()->to('/admin/login');
    }
}
