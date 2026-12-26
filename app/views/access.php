<?php if ($recovery !== ''): ?>
  <section class="notice"><h2>Сохраните код восстановления</h2><p>Код показывается один раз. После восстановления старый код перестаёт действовать.</p><p><code><?= h($recovery) ?></code></p><p><a href="login.php">Перейти ко входу</a></p></section>
<?php else: ?>
<form method="post" class="form"><?= token($csrf) ?>
  <?php if ($mode === 'register'): ?><label>Имя <input name="name" maxlength="100" required value="<?= h(input($_POST,'name')) ?>"></label><?php endif ?>
  <label>Логин <input name="username" autocomplete="username" required minlength="3" maxlength="32" pattern="[A-Za-z0-9._\-]{3,32}" value="<?= h(input($_POST,'username')) ?>"></label>
  <?php if ($mode === 'recover'): ?><label>Код восстановления <input name="code" required pattern="[0-9a-f]{32}" maxlength="32" autocomplete="off"></label><?php endif ?>
  <label><?= $mode === 'recover' ? 'Новый пароль' : 'Пароль' ?> <input name="password" type="password" required minlength="8" maxlength="72" autocomplete="<?= $mode === 'login' ? 'current-password' : 'new-password' ?>"></label>
  <button><?= $mode === 'login' ? 'Войти' : ($mode === 'register' ? 'Зарегистрироваться' : 'Установить новый пароль') ?></button>
</form>
<p><a href="login.php">Вход</a> · <a href="register.php">Регистрация</a> · <a href="recover.php">Восстановление пароля</a></p>
<?php endif ?>

