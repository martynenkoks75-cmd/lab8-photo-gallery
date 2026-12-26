<p class="lead">JPEG, PNG или WebP. До 4 МиБ и 12 мегапикселей.</p>
<form method="post" enctype="multipart/form-data" class="form"><?= token($csrf) ?>
<label>Имя автора <input name="author" maxlength="100" required value="<?= h(input($_POST,'author') ?: ($user['name'] ?? '')) ?>"></label>
<label>Заголовок (title) <input name="title" maxlength="120" required value="<?= h(input($_POST,'title')) ?>"></label>
<label>Описание изображения (alt) <input name="alt" maxlength="160" required value="<?= h(input($_POST,'alt')) ?>"></label>
<label>Изображение <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" required></label>
<button>Загрузить</button>
</form>

