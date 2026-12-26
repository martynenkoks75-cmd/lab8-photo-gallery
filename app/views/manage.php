<p class="lead">Роль: <?= $user['role'] === 'admin' ? 'администратор' : 'пользователь' ?>. <?= $user['role'] === 'admin' ? 'Доступно редактирование всех записей.' : 'Можно редактировать своё имя и свои комментарии.' ?></p>
<section class="section" id="users"><h2>Пользователи</h2><div class="table-wrap">
<table><thead><tr><th scope="col">Логин</th><th scope="col">Роль</th><th scope="col">Имя</th></tr></thead><tbody>
<?php foreach ($users as $account): ?><tr>
<td><?= h($account['username']) ?></td><td><?= $account['role'] === 'admin' ? 'Администратор' : 'Пользователь' ?></td>
<td><?php if ($mayEdit((int) $account['id'])): ?>
<form method="post" class="inline"><?= token($csrf) ?><input type="hidden" name="kind" value="user"><input type="hidden" name="id" value="<?= h($account['id']) ?>">
<input name="name" aria-label="Имя пользователя <?= h($account['username']) ?>" required maxlength="100" value="<?= h($account['name']) ?>"><button>Сохранить</button>
</form><?php else: ?><?= h($account['name']) ?><?php endif ?></td></tr><?php endforeach ?>
</tbody></table></div></section>
<section class="section" id="comments"><h2>Комментарии</h2>
<?php if (!$comments): ?><p>Комментариев пока нет.</p><?php endif ?>
<div class="table-wrap"><table><thead><tr><th scope="col">Фото</th><th scope="col">Автор и сообщение</th></tr></thead><tbody>
<?php foreach ($comments as $comment): ?><tr><td><a href="photo.php?id=<?= h($comment['photo_id']) ?>#comments">Фото № <?= h($comment['photo_id']) ?></a></td><td>
<?php if ($mayEdit(isset($comment['user_id']) ? (int) $comment['user_id'] : null)): ?>
<form method="post" class="form"><?= token($csrf) ?><input type="hidden" name="kind" value="comment"><input type="hidden" name="id" value="<?= h($comment['id']) ?>">
<label>Имя <input name="name" required maxlength="100" value="<?= h($comment['name']) ?>"></label>
<label>Сообщение <textarea name="body" rows="3" required maxlength="1000"><?= h($comment['body']) ?></textarea></label><button>Сохранить</button>
</form>
<?php else: ?><strong><?= h($comment['name']) ?></strong><p><?= h($comment['body']) ?></p><?php endif ?></td></tr><?php endforeach ?>
</tbody></table></div></section>

