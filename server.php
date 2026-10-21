<?php

$publicPath = __DIR__.'/public';
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/');

// Existing templates use /public/ asset URLs for the Apache deployment.
if (str_starts_with($uri, '/public/')) {
    $file = realpath($publicPath.substr($uri, 7));
    $types = [
        'css' => 'text/css',
        'js' => 'application/javascript',
        'svg' => 'image/svg+xml',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'gif' => 'image/gif',
        'webp' => 'image/webp',
        'ico' => 'image/x-icon',
        'woff' => 'font/woff',
        'woff2' => 'font/woff2',
        'ttf' => 'font/ttf',
        'mp3' => 'audio/mpeg',
    ];
    $extension = strtolower(pathinfo($file ?: '', PATHINFO_EXTENSION));

    if ($file && is_file($file) && str_starts_with($file, realpath($publicPath).DIRECTORY_SEPARATOR) && isset($types[$extension])) {
        header('Content-Type: '.$types[$extension]);
        readfile($file);
        return;
    }
}

if ($uri !== '/' && file_exists($publicPath.$uri)) {
    return false;
}

require_once $publicPath.'/index.php';
