<?php
declare(strict_types=1);

/**
 * ماژول CRM — مدیریت ریزش، نظرسنجی‌ها، نظرات و امتیازها، تیکت و شکایات،
 * ارتباطات (Omnichannel) و صف انتظار.
 *
 * Loaded automatically by App::loadRoutes() (routes/modules/*.php).
 *
 * Static segments are always declared before their {id} sibling because the
 * router returns the first pattern that matches.
 *
 * @var \App\Core\Router $router
 */

$router->group([
    'prefix'     => '/admin',
    'middleware' => ['Installed', 'Auth', 'Role:SUPER_ADMIN,ADMIN,BRANCH_MANAGER,RECEPTION'],
], function ($r): void {
    /* مدیریت ریزش */
    $r->get('/churn', 'Admin\ChurnController@index');
    $r->post('/churn/recompute', 'Admin\ChurnController@recompute')->middleware('Csrf');
    $r->post('/churn/{id:\d+}/note', 'Admin\ChurnController@note')->middleware('Csrf');
    $r->post('/churn/{id:\d+}/winback', 'Admin\ChurnController@winback')->middleware('Csrf');

    /* نظرسنجی‌ها */
    $r->get('/surveys', 'Admin\SurveyController@index');
    $r->post('/surveys', 'Admin\SurveyController@store')->middleware('Csrf');
    $r->get('/surveys/{id:\d+}', 'Admin\SurveyController@show');
    $r->post('/surveys/{id:\d+}/toggle', 'Admin\SurveyController@toggle')->middleware('Csrf');

    /* نظرات و امتیازها */
    $r->get('/reputation', 'Admin\ReputationController@index');
    $r->post('/reputation/{id:\d+}/reply', 'Admin\ReputationController@reply')->middleware('Csrf');
    $r->post('/reputation/{id:\d+}/status', 'Admin\ReputationController@status')->middleware('Csrf');

    /* تیکت و شکایات */
    $r->get('/tickets', 'Admin\TicketController@index');
    $r->get('/tickets/{id:\d+}', 'Admin\TicketController@show');
    $r->post('/tickets/{id:\d+}/reply', 'Admin\TicketController@reply')->middleware('Csrf');
    $r->post('/tickets/{id:\d+}/assign', 'Admin\TicketController@assign')->middleware('Csrf');
    $r->post('/tickets/{id:\d+}/priority', 'Admin\TicketController@priority')->middleware('Csrf');
    $r->post('/tickets/{id:\d+}/status', 'Admin\TicketController@status')->middleware('Csrf');

    /* ارتباطات (Omnichannel) */
    $r->get('/communications', 'Admin\CommunicationController@index');

    /* صف انتظار */
    $r->get('/waitlist', 'Admin\WaitlistController@index');
    $r->post('/waitlist', 'Admin\WaitlistController@store')->middleware('Csrf');
    $r->post('/waitlist/{id:\d+}/convert', 'Admin\WaitlistController@convert')->middleware('Csrf');
    $r->post('/waitlist/{id:\d+}/notify', 'Admin\WaitlistController@notify')->middleware('Csrf');
    $r->post('/waitlist/{id:\d+}/drop', 'Admin\WaitlistController@drop')->middleware('Csrf');
});
