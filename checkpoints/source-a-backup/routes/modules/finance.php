<?php
declare(strict_types=1);

/**
 * ماژول مالی — پرداخت‌ها، کیف پول، پورسانت، بهای تمام‌شده و سودآوری.
 *
 * Loaded automatically by App::loadRoutes() (routes/modules/*.php).
 *
 * @var \App\Core\Router $router
 */

/* ------------------------------------------------------------------ */
/* پرداخت‌ها + کیف پول + پورسانت — دسترسی finance.view                  */
/* ------------------------------------------------------------------ */
$router->group([
    'prefix'     => '/admin',
    'middleware' => ['Installed', 'Auth', 'Role:SUPER_ADMIN,ADMIN,BRANCH_MANAGER,RECEPTION'],
], function ($r): void {
    /* پرداخت‌ها */
    $r->get('/payments', 'Admin\PaymentController@index');
    $r->get('/payments/export', 'Admin\PaymentController@export');

    /* کیف پول */
    $r->get('/wallet', 'Admin\WalletController@index');
    $r->post('/wallet/adjust', 'Admin\WalletController@adjust')->middleware('Csrf');
    $r->get('/wallet/{id}', 'Admin\WalletController@show');

    /* پورسانت */
    $r->get('/commission', 'Admin\CommissionController@index');
    $r->get('/commission/export', 'Admin\CommissionController@export');
    $r->post('/commission/settle', 'Admin\CommissionController@settle')->middleware('Csrf');
    $r->get('/commission/{id}', 'Admin\CommissionController@show');
});

/* ------------------------------------------------------------------ */
/* بهای تمام‌شده + سودآوری — گزارش‌های مدیریتی، دسترسی reports.view      */
/* ------------------------------------------------------------------ */
$router->group([
    'prefix'     => '/admin',
    'middleware' => ['Installed', 'Auth', 'Role:SUPER_ADMIN,ADMIN,BRANCH_MANAGER'],
], function ($r): void {
    /* بهای تمام‌شده */
    $r->get('/cost', 'Admin\CostController@index');
    $r->get('/cost/export', 'Admin\CostController@export');
    $r->get('/cost/{id}', 'Admin\CostController@show');

    /* سودآوری */
    $r->get('/profitability', 'Admin\ProfitabilityController@index');
    $r->get('/profitability/chart', 'Admin\ProfitabilityController@chart');
});
