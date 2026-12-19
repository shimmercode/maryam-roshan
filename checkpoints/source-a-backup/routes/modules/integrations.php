<?php
declare(strict_types=1);

/**
 * ماژول یکپارچه‌سازی — سرویس‌های بیرونی، وب‌هوک‌ها و دفتر تماس تلفن ابری.
 *
 * Loaded automatically by App::loadRoutes() (routes/modules/*.php).
 *
 * Static segments are declared before their {id} sibling because the router
 * returns the first pattern that matches.
 *
 * @var \App\Core\Router $router
 */

/* ------------------------------------------------------------------ */
/* مرکز یکپارچه‌سازی — فقط مدیر ارشد و مدیر                             */
/* ------------------------------------------------------------------ */
$router->group([
    'prefix'     => '/admin',
    'middleware' => ['Installed', 'Auth', 'Role:SUPER_ADMIN,ADMIN'],
], function ($r): void {
    $r->get('/integrations', 'Admin\IntegrationController@index');

    /* مسیرهای ثابت پیش از {code} می‌آیند تا «settings» به عنوان کد سرویس خوانده نشود. */
    $r->post('/integrations/settings', 'Admin\IntegrationController@saveSettings')->middleware('Csrf');

    $r->post('/integrations/{code:[a-z0-9_]+}', 'Admin\IntegrationController@save')->middleware('Csrf');
    $r->post('/integrations/{code:[a-z0-9_]+}/ping', 'Admin\IntegrationController@ping')->middleware('Csrf');
    $r->post('/integrations/{code:[a-z0-9_]+}/webhooks', 'Admin\IntegrationController@createWebhook')->middleware('Csrf');
});

/* ------------------------------------------------------------------ */
/* دفتر تماس‌ها — پذیرش هم باید ببیند و ثبت کند                         */
/* ------------------------------------------------------------------ */
$router->group([
    'prefix'     => '/admin',
    'middleware' => ['Installed', 'Auth', 'Role:SUPER_ADMIN,ADMIN,BRANCH_MANAGER,RECEPTION'],
], function ($r): void {
    $r->get('/calls', 'Admin\IntegrationController@calls');
    $r->post('/calls', 'Admin\IntegrationController@storeCall')->middleware('Csrf');
    $r->post('/calls/{id:\d+}/analyse', 'Admin\IntegrationController@analyseCall')->middleware('Csrf');
});

/* ------------------------------------------------------------------ */
/* وب‌هوک ورودی سرویس‌های بیرونی                                        */
/* ------------------------------------------------------------------ */
/*
 * عمداً بیرون از Auth و Csrf: درخواست از سرور ارائه‌دهنده می‌آید، نه از
 * مرورگر کاربر، پس نه نشست دارد و نه توکن CSRF. به جای آن سه محافظ دارد:
 * توکن ۳۲ حرفی تصادفی در مسیر، فعال بودن رکورد وب‌هوک، و RateLimit.
 */
$router->group([
    'middleware' => ['Installed', 'RateLimit:webhook,240,60'],
], function ($r): void {
    $r->post(
        '/webhooks/{code:[a-z0-9_]+}/{token:[a-f0-9]{32}}',
        'Api\WebhookController@handle'
    );
});
