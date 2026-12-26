<p class="lead">Фотографии отсортированы по просмотрам.</p>
<?php if (!$photos): ?>
  <section class="empty"><h2>Галерея пока пуста</h2><p>Добавьте первый снимок с подписью и именем автора.</p><a class="button" href="upload.php">Загрузить фотографию</a></section>
<?php else: ?>
  <div class="catalog">
  <?php foreach ($photos as $item): ?>
    <article class="card"><a href="photo.php?id=<?= h($item['id']) ?>" aria-label="<?= h($item['title']) ?>">
      <img src="image.php?id=<?= h($item['id']) ?>&amp;thumb=1" alt="<?= h($item['alt']) ?>" title="<?= h($item['title']) ?>" loading="lazy">
    </a><div class="card__text"><h2><a href="photo.php?id=<?= h($item['id']) ?>"><?= h($item['title']) ?></a></h2>
      <p><?= h($item['author']) ?> · Просмотров: <?= h($item['views']) ?></p></div></article>
  <?php endforeach ?>
  </div>
<?php endif ?>

