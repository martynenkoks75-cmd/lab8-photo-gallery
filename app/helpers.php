<?php
declare(strict_types=1);

function h(mixed $value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function input(array $data, string $key): string {
    return is_string($data[$key] ?? null) ? trim($data[$key]) : '';
}

function fits(string $value, int $min, int $max): bool {
    if (strlen($value) > $max * 4) return false;
    $length = preg_match_all('/./us', $value);
    return $length !== false && $length >= $min && $length <= $max;
}

function id(array $data): int {
    $id = filter_var(input($data,'id'), FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
    if ($id === false) abort(404);
    return $id;
}

function redirect(string $target): never {
    header('Location: ' . $target, true, 303);
    exit;
}

function abort(int $status): never {
    http_response_code($status);
    header('Content-Type: text/plain; charset=UTF-8');
    exit(match ($status) {
        400 => 'Неверный запрос.', 403 => 'Доступ запрещён.', 404 => 'Страница не найдена.',
        405 => 'Метод не поддерживается.', default => 'Ошибка сервера.'
    });
}

function cookiePath(): string {
    return rtrim(str_replace('\\','/',dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/') . '/';
}

function token(string $csrf): string {
    return '<input type="hidden" name="csrf" value="' . h($csrf) . '">';
}

function saveImage(array $file): array {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || $file['size'] > 4 * 1024 * 1024) {
        throw new InvalidArgumentException('Выберите изображение размером до 4 МиБ.');
    }
    if (!extension_loaded('gd')) throw new InvalidArgumentException('В PHP необходимо включить GD.');
    $path = $file['tmp_name'];
    $info = @getimagesize($path);
    $types = [IMAGETYPE_JPEG=>'image/jpeg',IMAGETYPE_PNG=>'image/png',IMAGETYPE_WEBP=>'image/webp'];
    if (!$info || !isset($types[$info[2]]) || $info[0] * $info[1] > 12000000) {
        throw new InvalidArgumentException('Допустимы JPEG, PNG и WebP, до 12 мегапикселей.');
    }
    [$width,$height,$type] = $info;
    $image = @imagecreatefromstring(file_get_contents($path));
    if (!$image) throw new InvalidArgumentException('Не удалось прочитать изображение.');
    $scale = min(1, 420 / max($width,$height));
    $w = max(1,(int) round($width*$scale));
    $h = max(1,(int) round($height*$scale));
    $thumb = imagecreatetruecolor($w,$h);
    imagefill($thumb,0,0,imagecolorallocate($thumb,255,255,255));
    imagecopyresampled($thumb,$image,0,0,0,0,$w,$h,$width,$height);
    $key = bin2hex(random_bytes(16));
    $base = dataDir() . '/' . $key;
    if (!imagejpeg($thumb,$base . '-thumb.jpg',85)) {
        throw new RuntimeException('Не удалось записать миниатюру.');
    }
    if (!move_uploaded_file($path,$base)) {
        unlink($base . '-thumb.jpg');
        throw new RuntimeException('Не удалось записать оригинал.');
    }
    return [$key,$types[$type]];
}

