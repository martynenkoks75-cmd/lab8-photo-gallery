<form method="post" class="form"><?= token($csrf) ?>
<label>Заголовок (title) <input name="title" maxlength="120" required value="<?= h(input($_POST,'title') ?: $photo['title']) ?>"></label>
<label>Описание изображения (alt) <input name="alt" maxlength="160" required value="<?= h(input($_POST,'alt') ?: $photo['alt']) ?>"></label>
<button>Сохранить</button>
</form><p><a href="photo.php?id=<?= h($photo['id']) ?>">Вернуться к фотографии</a></p>

