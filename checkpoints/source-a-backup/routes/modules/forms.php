<?php
declare(strict_types=1);

/**
 * ماژول فرم‌ها — تعریف فرم، کارتابل، Form Workspace و گردش کار.
 *
 * Loaded automatically by App::loadRoutes() (routes/modules/*.php).
 *
 * Ordering note: static segments are declared BEFORE their {id} siblings,
 * because the router returns the first pattern that matches — otherwise
 * "/admin/forms/inbox" would be captured by "/admin/forms/{id}".
 *
 * Permission is enforced inside the controller (per action, plus row-level
 * scope) rather than only at the route, so an API caller and a browser caller
 * hit exactly the same rules.
 *
 * @var \App\Core\Router $router
 */

$router->group([
    'prefix'     => '/admin',
    'middleware' => ['Installed', 'Auth'],
], function ($r): void {
    /* فهرست و کارتابل — مسیرهای ثابت پیش از {id} */
    $r->get('/forms',       'Admin\FormController@index');
    $r->get('/forms/inbox', 'Admin\FormController@inbox');

    /* بسته‌ها و زنجیره‌های فرم — پیش از {id} چون مسیر ثابت است */
    $r->get('/forms/ranking',                     'Admin\FormController@ranking');
    $r->post('/forms/ranking',                    'Admin\FormController@saveRanking')->middleware('Csrf');
    $r->post('/forms/ranking/reset',              'Admin\FormController@resetRanking')->middleware('Csrf');
    $r->get('/forms/packages',                    'Admin\FormController@packages');
    $r->post('/forms/packages',                   'Admin\FormController@startPackage')->middleware('Csrf');
    $r->get('/forms/packages/{id:\d+}',           'Admin\FormController@package');
    $r->get('/forms/packages/{id:\d+}/print',     'Admin\FormController@printPackage');
    $r->post('/forms/packages/{id:\d+}/steps',    'Admin\FormController@startStep')->middleware('Csrf');

    /* Form Workspace و عملیات روی یک نمونه */
    $r->get('/forms/submissions/{id:\d+}',            'Admin\FormController@workspace');
    /* fragment پنل کشویی — همان Workspace بدون چیدمان صفحه */
    $r->get('/forms/submissions/{id:\d+}/panel',      'Admin\FormController@panel');
    /* انتقال به مرحله بعد زنجیره (خروجی این فرم = ورودی فرم بعد) */
    $r->post('/forms/submissions/{id:\d+}/advance',   'Admin\FormController@advance')->middleware('Csrf');
    $r->get('/forms/submissions/{id:\d+}/print',      'Admin\FormController@printView');
    $r->post('/forms/submissions/{id:\d+}/save',      'Admin\FormController@save')->middleware('Csrf');
    $r->post('/forms/submissions/{id:\d+}/transition', 'Admin\FormController@transition')->middleware('Csrf');

    /* نمونه‌های یک فرم و ایجاد نمونه تازه */
    $r->get('/forms/{id:\d+}',        'Admin\FormController@submissions');
    $r->post('/forms/{id:\d+}/start', 'Admin\FormController@startSubmission')->middleware('Csrf');
});

/**
 * «فرم‌های من» در پرتال پرسنل.
 *
 * Only the list and the create action live here; filling reuses the shared
 * Form Workspace under /admin/forms/submissions/{id}, which applies its own
 * ownership check — so a specialist reaching it is scoped to their own rows.
 */
$router->group([
    'prefix'     => '/staff',
    'middleware' => ['Installed', 'Auth', 'Role:SPECIALIST,BRANCH_MANAGER,ADMIN,SUPER_ADMIN'],
], function ($r): void {
    $r->get('/forms',                  'Staff\FormController@index');
    $r->post('/forms/{id:\d+}/start', 'Staff\FormController@start')->middleware('Csrf');
});
