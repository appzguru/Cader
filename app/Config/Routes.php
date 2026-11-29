<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->addPlaceholder('uuid', '[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}');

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
    $r->get('projecten/(:uuid)', 'Projecten::toon/$1');
    $r->get('projecten/(:uuid)/bewerken', 'Projecten::bewerken/$1');
    $r->post('projecten/(:uuid)', 'Projecten::bijwerken/$1');
    $r->post('projecten/(:uuid)/verwijderen', 'Projecten::verwijderen/$1');
    $r->get('projecten/(:uuid)/export', 'Projecten::export/$1');

    $r->get('projecten/(:uuid)/vragenlijsten/nieuw', 'Vragenlijsten::nieuw/$1');
    $r->post('projecten/(:uuid)/vragenlijsten', 'Vragenlijsten::opslaan/$1');
    $r->get('vragenlijsten/(:uuid)', 'Vragenlijsten::toon/$1');
    $r->get('vragenlijsten/(:uuid)/voorbeeld', 'Vragenlijsten::voorbeeld/$1');
    $r->get('vragenlijsten/(:uuid)/bewerken', 'Vragenlijsten::bewerken/$1');
    $r->post('vragenlijsten/(:uuid)', 'Vragenlijsten::bijwerken/$1');
    $r->post('vragenlijsten/(:uuid)/verwijderen', 'Vragenlijsten::verwijderen/$1');

    $r->post('vragenlijsten/(:uuid)/uitnodigingen', 'Uitnodigingen::toevoegen/$1');
    $r->get('uitnodigingen/(:uuid)', 'Uitnodigingen::toon/$1');
    $r->post('uitnodigingen/(:uuid)/hernoemen', 'Uitnodigingen::hernoemen/$1');
    $r->post('uitnodigingen/(:uuid)/heropenen', 'Uitnodigingen::heropenen/$1');
    $r->post('uitnodigingen/(:uuid)/verwijderen', 'Uitnodigingen::verwijderen/$1');
});

// Respondent: persoonlijke link, bv. https://cader.minisaas.nl/Ab3dE...
$routes->get('([A-Za-z0-9]{24})', 'Invullen::toon/$1');
$routes->post('([A-Za-z0-9]{24})/opslaan', 'Invullen::opslaan/$1');
$routes->post('([A-Za-z0-9]{24})/insturen', 'Invullen::insturen/$1');
