<?php
declare(strict_types=1);
/** Shared CLI bootstrap for maintenance/seed scripts (mirrors public/index.php). */
define('MR_ROOT', __DIR__);
require_once MR_ROOT.'/app/core/Env.php';
require_once MR_ROOT.'/app/core/Config.php';
require_once MR_ROOT.'/app/core/Autoloader.php';
App\Core\Env::load(MR_ROOT.'/.env');
App\Core\Autoloader::register(MR_ROOT.'/app');
App\Core\Config::boot(MR_ROOT.'/config');
require_once MR_ROOT.'/app/helpers/functions.php';
date_default_timezone_set('Asia/Tehran');
mb_internal_encoding('UTF-8');
