<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Kode Laravel berada di subfolder app_spera (diblokir dari browser lewat .htaccess)
$basePath = __DIR__.'/app_spera';

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = $basePath.'/storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require $basePath.'/vendor/autoload.php';

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once $basePath.'/bootstrap/app.php';

// Folder publik = htdocs (tempat build/ dan uploads/), bukan app_spera/public
$app->usePublicPath(__DIR__);

$app->handleRequest(Request::capture());
