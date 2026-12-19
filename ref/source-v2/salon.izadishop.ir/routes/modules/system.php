<?php
declare(strict_types=1);

/**
 * ماژول سیستم — جادوگر ارتقای وب و جادوگر ورود اطلاعات قدیمی.
 *
 * Loaded automatically by App::loadRoutes() (routes/modules/*.php).
 * دسترسی‌ها در سطح کنترلر با authorize() بررسی می‌شوند؛ نقش‌های اینجا لایه
 * بیرونی‌اند (فقط مدیران ارشد/مدیر کل می‌توانند وارد شوند).
 *
 * @var \App\Core\Router $router
 */

$router->group([
    'prefix'     => '/admin',
    'middleware' => ['Installed', 'Auth', 'Role:SUPER_ADMIN,ADMIN'],
], function ($r): void {
    /* جادوگر ارتقا — state با GET، اجرا/تلاش/ریست با POST + CSRF */
    $r->get('/system/upgrade', 'Admin\SystemUpgradeController@index');
    $r->get('/system/upgrade/state', 'Admin\SystemUpgradeController@state');
    $r->post('/system/upgrade/run', 'Admin\SystemUpgradeController@run')->middleware('Csrf');
    $r->post('/system/upgrade/retry', 'Admin\SystemUpgradeController@retry')->middleware('Csrf');
    $r->post('/system/upgrade/reset', 'Admin\SystemUpgradeController@reset')->middleware('Csrf');

    /* جادوگر ورود اطلاعات قدیمی (اکسل/CSV) */
    $r->get('/import/legacy', 'Admin\LegacyImportController@index');
    $r->post('/import/legacy/upload', 'Admin\LegacyImportController@upload')->middleware('Csrf');
    $r->get('/import/legacy/preview', 'Admin\LegacyImportController@preview');
    $r->post('/import/legacy/confirm', 'Admin\LegacyImportController@confirm')->middleware('Csrf');
    $r->post('/import/legacy/run', 'Admin\LegacyImportController@run')->middleware('Csrf');
    $r->get('/import/legacy/status', 'Admin\LegacyImportController@status');
    $r->post('/import/legacy/cancel', 'Admin\LegacyImportController@cancel')->middleware('Csrf');
    $r->get('/import/legacy/quarantine', 'Admin\LegacyImportController@quarantine');
});
