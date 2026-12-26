<?php
declare(strict_types=1);
require __DIR__ . '/config.php';
require __DIR__ . '/helpers.php';
require __DIR__ . '/Model.php';
require __DIR__ . '/Controller.php';

ini_set('session.use_strict_mode','1');
session_name('lab8_gallery');
session_set_cookie_params(['path'=>cookiePath(),'secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly'=>true,'samesite'=>'Lax']);
session_start();
header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store');
try {
    (new GalleryController(new GalleryModel(db())))->dispatch($page);
} catch (Throwable $error) {
    error_log((string) $error);
    abort(500);
}

