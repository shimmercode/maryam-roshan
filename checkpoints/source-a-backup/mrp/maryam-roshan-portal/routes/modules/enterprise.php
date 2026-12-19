<?php
declare(strict_types=1);

/**
 * ماژول Enterprise — تأمین‌کنندگان، چرخهٔ خرید، گردش کار و تأییدیه‌ها،
 * مرکز امنیت، نقش‌ها و دسترسی‌ها، قالب‌های پیام و نمای چندشعبه.
 *
 * Loaded automatically by App::loadRoutes() (routes/modules/*.php).
 *
 * Static segments are always declared before their {id} sibling because the
 * router returns the first pattern that matches.
 *
 * @var \App\Core\Router $router
 */

/* ------------------------------------------------------------------ */
/* انبار و تأمین — تأمین‌کنندگان و چرخهٔ خرید                           */
/* ------------------------------------------------------------------ */
$router->group([
    'prefix'     => '/admin',
    'middleware' => ['Installed', 'Auth', 'Role:SUPER_ADMIN,ADMIN,BRANCH_MANAGER'],
], function ($r): void {
    /* تأمین‌کنندگان */
    $r->get('/suppliers', 'Admin\SupplierController@index');
    $r->post('/suppliers', 'Admin\SupplierController@store')->middleware('Csrf');
    $r->post('/suppliers/{id:\d+}/update', 'Admin\SupplierController@update')->middleware('Csrf');
    $r->post('/suppliers/{id:\d+}/status', 'Admin\SupplierController@status')->middleware('Csrf');

    /* درخواست خرید — سفارش، تأیید و رسید کالا */
    $r->get('/procurement', 'Admin\ProcurementController@index');
    $r->get('/procurement/create', 'Admin\ProcurementController@create');
    $r->post('/procurement', 'Admin\ProcurementController@store')->middleware('Csrf');
    $r->get('/procurement/{id:\d+}', 'Admin\ProcurementController@show');
    $r->post('/procurement/{id:\d+}/status', 'Admin\ProcurementController@status')->middleware('Csrf');
    $r->post('/procurement/{id:\d+}/receive', 'Admin\ProcurementController@receive')->middleware('Csrf');

    /* قالب‌های پیام */
    $r->get('/templates', 'Admin\TemplateController@index');
    $r->post('/templates', 'Admin\TemplateController@store')->middleware('Csrf');
    $r->post('/templates/preview', 'Admin\TemplateController@preview')->middleware('Csrf');
    $r->post('/templates/{id:\d+}/update', 'Admin\TemplateController@update')->middleware('Csrf');
    $r->post('/templates/{id:\d+}/toggle', 'Admin\TemplateController@toggle')->middleware('Csrf');
});

/* ------------------------------------------------------------------ */
/* گردش کار و تأییدیه‌ها — هر کاربر پنل می‌تواند درخواست بدهد            */
/* ------------------------------------------------------------------ */
$router->group([
    'prefix'     => '/admin',
    'middleware' => ['Installed', 'Auth', 'Role:SUPER_ADMIN,ADMIN,BRANCH_MANAGER,RECEPTION,SPECIALIST'],
], function ($r): void {
    $r->get('/workflow', 'Admin\WorkflowController@index');
    $r->get('/workflow/create', 'Admin\WorkflowController@create');
    $r->post('/workflow', 'Admin\WorkflowController@store')->middleware('Csrf');
    $r->get('/workflow/{id:\d+}', 'Admin\WorkflowController@show');
    $r->post('/workflow/{id:\d+}/decide', 'Admin\WorkflowController@decide')->middleware('Csrf');
    $r->post('/workflow/{id:\d+}/cancel', 'Admin\WorkflowController@cancel')->middleware('Csrf');
});

/* ------------------------------------------------------------------ */
/* مرکز امنیت، نقش‌ها و نمای چندشعبه — فقط مدیران                      */
/* ------------------------------------------------------------------ */
$router->group([
    'prefix'     => '/admin',
    'middleware' => ['Installed', 'Auth', 'Role:SUPER_ADMIN,ADMIN'],
], function ($r): void {
    /* مرکز امنیت */
    $r->get('/security', 'Admin\SecurityController@index');
    $r->post('/security/sessions/revoke', 'Admin\SecurityController@revokeSession')->middleware('Csrf');
    $r->post('/security/two-factor', 'Admin\SecurityController@twoFactor')->middleware('Csrf');

    /* نقش‌ها و دسترسی‌ها */
    $r->get('/roles', 'Admin\RoleController@index');
    $r->post('/roles', 'Admin\RoleController@store')->middleware('Csrf');
    $r->get('/roles/{id:\d+}', 'Admin\RoleController@show');
    $r->post('/roles/{id:\d+}/permissions', 'Admin\RoleController@savePermissions')->middleware('Csrf');
    $r->post('/roles/{id:\d+}/delete', 'Admin\RoleController@destroy')->middleware('Csrf');

    /* نمای چندشعبه */
    $r->get('/branches-overview', 'Admin\BranchOverviewController@index');
    $r->get('/branches-overview/chart', 'Admin\BranchOverviewController@chart');
});
