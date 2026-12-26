<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/app/config.php';
$name = strtolower($argv[1] ?? '');
$statement = db()->prepare("UPDATE users SET role='admin' WHERE username=?");
$statement->execute([$name]);
if ($statement->rowCount() !== 1) {
    fwrite(STDERR,"Пользователь не найден или уже администратор.\n");
    exit(1);
}
echo "Роль администратора назначена.\n";

