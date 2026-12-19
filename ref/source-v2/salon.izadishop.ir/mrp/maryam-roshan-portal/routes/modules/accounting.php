<?php
declare(strict_types=1);

/**
 * ماژول حسابداری — دفتر کل دوطرفه، دفاتر، تراز و صورت‌های مالی.
 *
 * Loaded automatically by App::loadRoutes() (routes/modules/*.php).
 *
 * Static segments are declared before their {id} sibling because the router
 * returns the first pattern that matches — otherwise «create» would be read
 * as an entry id.
 *
 * دسترسی‌ها در سطح کنترلر با authorize() بررسی می‌شوند؛ نقش‌های اینجا لایه
 * بیرونی‌اند، نه تنها لایه.
 *
 * @var \App\Core\Router $router
 */

/* ------------------------------------------------------------------ */
/* گزارش‌ها و دفاتر — مدیریت و حسابدار                                  */
/* ------------------------------------------------------------------ */
$router->group([
    'prefix'     => '/admin',
    'middleware' => ['Installed', 'Auth', 'Role:SUPER_ADMIN,ADMIN,SUPERVISOR,ACCOUNTANT,BRANCH_MANAGER'],
], function ($r): void {
    $r->get('/accounting', 'Admin\AccountingController@index');

    /* دفتر روزنامه — «create» پیش از {id} تا با شناسه سند اشتباه گرفته نشود. */
    $r->get('/accounting/entries', 'Admin\AccountingController@entries');
    $r->get('/accounting/entries/create', 'Admin\AccountingController@createEntry');
    $r->get('/accounting/entries/{id:\d+}', 'Admin\AccountingController@showEntry');

    /* دفاتر و گزارش‌ها */
    $r->get('/accounting/ledger/{id:\d+}', 'Admin\AccountingController@ledger');
    $r->get('/accounting/trial-balance', 'Admin\AccountingController@trialBalance');
    $r->get('/accounting/statements', 'Admin\AccountingController@statements');
    $r->get('/accounting/accounts', 'Admin\AccountingController@accounts');
    $r->get('/accounting/periods', 'Admin\AccountingController@periods');
});

/* ------------------------------------------------------------------ */
/* ثبت و اصلاح سند — نوشتن در دفتر                                      */
/* ------------------------------------------------------------------ */
$router->group([
    'prefix'     => '/admin',
    'middleware' => ['Installed', 'Auth', 'Role:SUPER_ADMIN,ADMIN,ACCOUNTANT', 'Csrf'],
], function ($r): void {
    $r->post('/accounting/entries', 'Admin\AccountingController@storeEntry');

    /*
     * سند ثبت‌شده مسیر ویرایش یا حذف ندارد — عمدی. تنها راه اصلاح، سند
     * معکوس است تا ردّ حسابرسی دست‌نخورده بماند.
     */
    $r->post('/accounting/entries/{id:\d+}/reverse', 'Admin\AccountingController@reverseEntry');

    /* ثبت اسناد جامانده رویدادهایی که پیش از فعال شدن ماژول رخ داده‌اند. */
    $r->post('/accounting/backfill', 'Admin\AccountingController@backfill');
});

/* ------------------------------------------------------------------ */
/* پیکربندی دفتر — فقط مدیر ارشد و مدیر                                 */
/* ------------------------------------------------------------------ */
$router->group([
    'prefix'     => '/admin',
    'middleware' => ['Installed', 'Auth', 'Role:SUPER_ADMIN,ADMIN', 'Csrf'],
], function ($r): void {
    $r->post('/accounting/accounts', 'Admin\AccountingController@storeAccount');
    $r->post('/accounting/rules', 'Admin\AccountingController@saveRule');
    $r->post('/accounting/periods', 'Admin\AccountingController@storePeriod');
    $r->post('/accounting/periods/{id:\d+}/close', 'Admin\AccountingController@closePeriod');
});
