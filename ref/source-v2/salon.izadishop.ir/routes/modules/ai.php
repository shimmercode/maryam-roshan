<?php
declare(strict_types=1);

/**
 * مسیرهای لایه هوش مصنوعی.
 *
 * همه زیر /admin و پشت Auth؛ نوشتن‌ها با Csrf. اجرای تحلیل از مشاهده جدا
 * شده چون هر اجرا هزینه دارد.
 */

/** @var \App\Core\Router $router */

$router->group([
    'prefix'     => '/admin',
    'middleware' => ['Installed', 'Auth'],
], function ($r): void {
    $r->get('/ai', 'Admin\AiController@index');
    $r->post('/ai/ping', 'Admin\AiController@ping')->middleware('Csrf');
    $r->post('/ai/settings', 'Admin\AiController@save')->middleware('Csrf');
    $r->get('/ai/offers/{id:\d+}', 'Admin\AiController@offers');

    // اجرای دستیارها — نوشتن نیست ولی هزینه دارد، پس POST + Csrf + سقف نرخ
    $r->post('/ai/assist', 'Admin\AiController@assist')
      ->middleware(['Csrf', 'RateLimit:ai_assist,60,300']);
});
