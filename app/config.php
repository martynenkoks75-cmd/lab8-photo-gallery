<?php
declare(strict_types=1);

function dataDir(): string {
    $dir = getenv('LAB8_STORAGE') ?: sys_get_temp_dir() . '/lab8-gallery-' . substr(hash('sha256', __DIR__), 0, 16);
    if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
        throw new RuntimeException('Каталог данных недоступен.');
    }
    return $dir;
}

function db(): PDO {
    $dsn = getenv('LAB8_DSN') ?: 'sqlite:' . dataDir() . '/gallery.sqlite';
    $pdo = new PDO($dsn, getenv('LAB8_DB_USER') ?: '', getenv('LAB8_DB_PASSWORD') ?: '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
    if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
        $pdo->exec('PRAGMA foreign_keys = ON');
        $pdo->exec('PRAGMA busy_timeout = 5000');
        $pdo->exec(file_get_contents(dirname(__DIR__) . '/database/sqlite.sql'));
    }
    return $pdo;
}

