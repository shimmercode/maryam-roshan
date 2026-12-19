<?php
declare(strict_types=1);

/**
 * ماژول عملیات زنده — تخته وضعیت زنده، منابع و ظرفیت، حضور و غیاب،
 * موتور رزرو و پنل کار پرسنل.
 *
 * Loaded automatically by App::loadRoutes() (routes/modules/*.php).
 *
 * @var \App\Core\Router $router
 */

/* ------------------------------------------------------------------ */
/* تخته وضعیت زنده + منابع + حضور و غیاب                               */
/* ------------------------------------------------------------------ */
$router->group([
    'prefix'     => '/admin',
    'middleware' => ['Installed', 'Auth', 'Role:SUPER_ADMIN,ADMIN,BRANCH_MANAGER,RECEPTION'],
], function ($r): void {
    /* تخته وضعیت زنده */
    $r->get('/live', 'Admin\LiveBoardController@index');
    $r->get('/live/feed', 'Admin\LiveBoardController@feed');

    /* منابع و ظرفیت */
    $r->get('/resources', 'Admin\ResourceController@index');
    $r->post('/resources', 'Admin\ResourceController@store')->middleware('Csrf');
    $r->get('/resources/{id}', 'Admin\ResourceController@show');
    $r->post('/resources/{id}', 'Admin\ResourceController@update')->middleware('Csrf');
    $r->post('/resources/{id}/delete', 'Admin\ResourceController@destroy')->middleware('Csrf');
    $r->post('/resources/{id}/availability', 'Admin\ResourceController@saveAvailability')->middleware('Csrf');

    /* حضور و غیاب */
    $r->get('/attendance', 'Admin\AttendanceController@index');
    $r->get('/attendance/export', 'Admin\AttendanceController@export');
    $r->post('/attendance', 'Admin\AttendanceController@save')->middleware('Csrf');
});

/* ------------------------------------------------------------------ */
/* موتور رزرو — تنظیمات، فقط مدیران                                    */
/* ------------------------------------------------------------------ */
$router->group([
    'prefix'     => '/admin',
    'middleware' => ['Installed', 'Auth', 'Role:SUPER_ADMIN,ADMIN'],
], function ($r): void {
    $r->get('/booking-rules', 'Admin\BookingRuleController@index');
    $r->post('/booking-rules', 'Admin\BookingRuleController@save')->middleware('Csrf');
    $r->post('/booking-rules/thresholds', 'Admin\BookingRuleController@saveThresholds')->middleware('Csrf');
});

/* ------------------------------------------------------------------ */
/* پنل کار پرسنل — منبع داده‌های تخته زنده                              */
/* ------------------------------------------------------------------ */
$router->group([
    'prefix'     => '/staff',
    'middleware' => ['Installed', 'Auth', 'Role:SPECIALIST,BRANCH_MANAGER,ADMIN,SUPER_ADMIN'],
], function ($r): void {
    $r->get('/work', 'Staff\WorkController@index');
    $r->post('/work/check-in', 'Staff\WorkController@checkIn')->middleware('Csrf');
    $r->post('/work/check-out', 'Staff\WorkController@checkOut')->middleware('Csrf');
    $r->post('/work/{id}/arrive', 'Staff\WorkController@arrive')->middleware('Csrf');
    $r->post('/work/{id}/start', 'Staff\WorkController@start')->middleware('Csrf');
    $r->post('/work/{id}/finish', 'Staff\WorkController@finish')->middleware('Csrf');
});
