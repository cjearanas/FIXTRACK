<?php

use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// The free host serves the site over HTTPS but PHP may not be told so: make links and cookies use https.
// (Set to false only if you open the site with plain http.)
define('FX_FORCE_HTTPS', true);
if (FX_FORCE_HTTPS) {
    $_SERVER['HTTPS'] = 'on';
    $_SERVER['SERVER_PORT'] = 443;
}

// The Laravel application lives in the "laravel" folder next to this file
$appDir = __DIR__ . '/laravel';

// Maintenance mode
if (file_exists($maintenance = $appDir . '/storage/framework/maintenance.php')) {
    require $maintenance;
}

require $appDir . '/vendor/autoload.php';

/** @var \Illuminate\Foundation\Application $app */
$app = require_once $appDir . '/bootstrap/app.php';

// "public" is this folder (htdocs), so public_path('uploads') is htdocs/uploads
$app->usePublicPath(__DIR__);

$app->handleRequest(Request::capture());
