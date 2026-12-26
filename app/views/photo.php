<figure class="original">
  <a href="image.php?id=<?= h($photo['id']) ?>" target="_blank" rel="noopener">
    <img src="image.php?id=<?= h($photo['id']) ?>" alt="<?= h($photo['alt']) ?>" title="<?= h($photo['title']) ?>">
  </a>
  <figcaption><?= h($photo['author']) ?> · Просмотров: <?= h($photo['views']) ?></figcaption>
</figure>
<?php if ($editable): ?><p><a href="edit.php?id=<?= h($photo['id']) ?>">Редактировать title и alt</a></p><?php endif ?>
<section id="comments" class="section"><h2>Комментарии</h2>
  <?php if (!$comments): ?><p>Комментариев пока нет.</p><?php endif ?>
  <?php foreach ($comments as $comment): ?>
    <article class="comment"><h3><?= h($comment['name']) ?></h3><time><?= h($comment['created_at']) ?></time><p><?= h($comment['body']) ?></p></article>
  <?php endforeach ?>
  <form method="post" class="form"><?= token($csrf) ?>
    <label>Имя <input name="name" maxlength="100" required value="<?= h(input($_POST,'name') ?: ($user['name'] ?? '')) ?>"></label>
    <label>Комментарий <textarea name="body" rows="4" maxlength="1000" required><?= h(input($_POST,'body')) ?></textarea></label>
    <button>Добавить комментарий</button>
  </form>
</section>

