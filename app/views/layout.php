<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="<?= h($title) ?> — учебная фотогалерея на PHP.">
  <title><?= h($title) ?> — Фототека</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<a class="skip" href="#content">К содержанию</a>
<header class="bar"><div class="wrap bar__inner">
  <a class="brand" href="index.php">Фототека</a>
  <nav aria-label="Разделы"><a href="index.php">Галерея</a><a href="upload.php">Загрузить фото</a>
  <?php if ($user): ?>
    <a href="manage.php">Управление</a>
    <form method="post" action="logout.php"><?= token($csrf) ?><button class="plain">Выйти</button></form>
  <?php else: ?><a href="login.php">Войти</a><?php endif ?>
  </nav>
</div></header>
<main class="wrap main" id="content">
  <p class="eyebrow">Лабораторная № 8 · PHP / MVC</p>
  <h1><?= h($title) ?></h1>
  <?php if ($notice !== ''): ?><p class="notice" role="status"><?= h($notice) ?></p><?php endif ?>
  <?php if (!empty($error)): ?><p class="error" role="alert"><?= h($error) ?></p><?php endif ?>
  <?php require __DIR__ . '/' . $page . '.php'; ?>
</main>
<footer class="wrap footer">Бондаренко Ксения Константиновна · Веб-программирование</footer>
</body>
</html>

