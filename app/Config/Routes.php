<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index');

// Admin: inloggen
$routes->get('admin/login', 'Admin\Auth::login');
$routes->post('admin/login', 'Admin\Auth::inloggen');
$routes->post('admin/uitloggen', 'Admin\Auth::uitloggen');

// Admin: alleen na inloggen
$routes->group('admin', ['filter' => 'admin', 'namespace' => 'App\Controllers\Admin'], static function (RouteCollection $r): void {
    $r->get('/', 'Projecten::index');

    $r->get('projecten/nieuw', 'Projecten::nieuw');
    $r->post('projecten', 'Projecten::opslaan');
    $r->get('projecten/(:num)', 'Projecten::toon/$1');
    $r->get('projecten/(:num)/bewerken', 'Projecten::bewerken/$1');
    $r->post('projecten/(:num)', 'Projecten::bijwerken/$1');
    $r->post('projecten/(:num)/verwijderen', 'Projecten::verwijderen/$1');
    $r->get('projecten/(:num)/export', 'Projecten::export/$1');

    $r->get('projecten/(:num)/vragenlijsten/nieuw', 'Vragenlijsten::nieuw/$1');
    $r->post('projecten/(:num)/vragenlijsten', 'Vragenlijsten::opslaan/$1');
    $r->get('vragenlijsten/(:num)', 'Vragenlijsten::toon/$1');
    $r->get('vragenlijsten/(:num)/voorbeeld', 'Vragenlijsten::voorbeeld/$1');
    $r->get('vragenlijsten/(:num)/bewerken', 'Vragenlijsten::bewerken/$1');
    $r->post('vragenlijsten/(:num)', 'Vragenlijsten::bijwerken/$1');
    $r->post('vragenlijsten/(:num)/verwijderen', 'Vragenlijsten::verwijderen/$1');

    $r->post('vragenlijsten/(:num)/uitnodigingen', 'Uitnodigingen::toevoegen/$1');
    $r->get('uitnodigingen/(:num)', 'Uitnodigingen::toon/$1');
    $r->post('uitnodigingen/(:num)/hernoemen', 'Uitnodigingen::hernoemen/$1');
    $r->post('uitnodigingen/(:num)/heropenen', 'Uitnodigingen::heropenen/$1');
    $r->post('uitnodigingen/(:num)/verwijderen', 'Uitnodigingen::verwijderen/$1');
});

// Respondent: persoonlijke link, bv. https://cader.minisaas.nl/Ab3dE...
$routes->get('([A-Za-z0-9]{24})', 'Invullen::toon/$1');
$routes->post('([A-Za-z0-9]{24})/opslaan', 'Invullen::opslaan/$1');
$routes->post('([A-Za-z0-9]{24})/insturen', 'Invullen::insturen/$1');
