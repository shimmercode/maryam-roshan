<?php

declare(strict_types=1);

/**
 * مسیرهای ماژول‌های اختصاصی.
 *
 * همه‌ی ماژول‌ها زیر یک مسیر پارامتری می‌آیند: /admin/m/{module}
 *
 * نام ماژول در کنترلر با فهرست ثبت‌شده در ModuleRegistry بررسی می‌شود، پس
 * نامِ ناشناس به ۴۰۴ می‌رسد و هرگز به پایگاه داده نمی‌رود. الگوی مسیر هم
 * فقط حروف کوچک و زیرخط را می‌پذیرد.
 */

/** @var \App\Core\Router $router */

$router->group([
    'prefix'     => '/admin',
    'middleware' => ['Installed', 'Auth'],
], function ($r): void {
    $r->get('/m/{key:[a-z_]+}', 'Admin\ModuleController@index');
    $r->get('/m/{key:[a-z_]+}/create', 'Admin\ModuleController@create');
    $r->post('/m/{key:[a-z_]+}', 'Admin\ModuleController@store')->middleware('Csrf');
    $r->get('/m/{key:[a-z_]+}/{id:\d+}/edit', 'Admin\ModuleController@edit');
    $r->post('/m/{key:[a-z_]+}/{id:\d+}', 'Admin\ModuleController@update')->middleware('Csrf');
    $r->post('/m/{key:[a-z_]+}/{id:\d+}/delete', 'Admin\ModuleController@destroy')->middleware('Csrf');
});
