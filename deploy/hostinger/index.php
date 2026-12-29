<?php

/**
 * Front controller for Hostinger when the project lives OUTSIDE the web root (security S6).
 *
 * Use this only if public_html cannot be a symlink to the project's public folder:
 *   ~/nurseryflow/            the whole Laravel project (moved out of public_html)
 *   ~/public_html/            a copy of ~/nurseryflow/public/* with THIS file as index.php
 *
 * Change $project if the folder has another name.
 */

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

$project = __DIR__ . '/../nurseryflow';

if (file_exists($maintenance = $project . '/storage/framework/maintenance.php')) {
    require $maintenance;
}

require $project . '/vendor/autoload.php';

$app = require_once $project . '/bootstrap/app.php';

// public_path() must point at this folder (public_html), not ~/nurseryflow/public.
$app->instance('path.public', __DIR__);

$kernel = $app->make(Kernel::class);

$response = $kernel->handle(
    $request = Request::capture()
)->send();

$kernel->terminate($request, $response);
