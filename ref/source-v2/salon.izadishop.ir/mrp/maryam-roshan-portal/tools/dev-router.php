<?php
declare(strict_types=1);

/**
 * Router shim for PHP's built-in development server ONLY.
 *
 * Production serves this app through Apache, where public/.htaccess rewrites
 * everything that is not a real file to index.php. The built-in server has no
 * .htaccess, and when it is started with a router script it hands EVERY
 * request to that script — including /assets/css/app.css, which then 404s
 * because the front controller has no route for it.
 *
 * Returning false tells the built-in server "serve this path from disk
 * yourself", which reproduces the Apache behaviour closely enough for local
 * work. This file is never used in production.
 *
 * Usage:
 *   php -S 0.0.0.0:8000 -t public tools/dev-router.php
 */

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$file = __DIR__ . '/../public' . $path;

// Serve existing static files directly — but never hand out a PHP source file
// other than the front controller itself.
if ($path !== '/' && is_file($file) && !str_ends_with(strtolower($file), '.php')) {
    return false;
}

require __DIR__ . '/../public/index.php';
