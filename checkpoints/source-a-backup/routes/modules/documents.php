<?php
declare(strict_types=1);

/**
 * آیین‌نامه و اسناد — تب مستقل.
 *
 * این بخش قبلاً زیرمجموعه «تنظیمات» بود و پیدا کردنش سخت بود؛ حالا آدرس
 * اختصاصی خودش را دارد. آدرس قدیمی حفظ شده و به آدرس جدید هدایت می‌کند تا
 * بوکمارک‌ها و لینک‌های قبلی نشکنند.
 *
 * Loaded automatically by App::loadRoutes() (routes/modules/*.php).
 *
 * @var \App\Core\Router $router
 */

$router->group([
    'prefix'     => '/admin',
    'middleware' => ['Installed', 'Auth', 'Role:SUPER_ADMIN,ADMIN'],
], function ($r): void {
    $r->get('/documents', 'Admin\SettingController@documents');
    $r->post('/documents', 'Admin\SettingController@uploadDocument')->middleware('Csrf');
    $r->post('/documents/{id}/delete', 'Admin\SettingController@deleteDocument')->middleware('Csrf');
    $r->get('/documents/{id}/download', 'Admin\SettingController@downloadDocument');
});
