<?php $register = $params['mode'] === 'register'; ?>
<section class="auth">
	<h1><?= $register ? 'Регистрация' : 'Вход' ?></h1>
	<p><?= $register ? 'Создайте аккаунт, чтобы бронировать сеансы.' : 'Войдите, чтобы управлять своими бронированиями.' ?></p>
	<form id="auth-form" method="post" data-mode="<?= $register ? 'register' : 'login' ?>">
		<?php if ($register): ?>
			<label>Логин<input name="login" autocomplete="username" maxlength="100" required></label>
		<?php endif; ?>
		<label>Email<input type="email" name="email" autocomplete="email" maxlength="254" required></label>
		<label>Пароль<input type="password" name="password" autocomplete="<?= $register ? 'new-password' : 'current-password' ?>" <?= $register ? ' minlength="8"' : '' ?> maxlength="72" required></label>
		<?php if ($register): ?>
			<small>Не менее 8 символов и не более 72 байт.</small>
		<?php endif; ?>
		<button type="submit"><?= $register ? 'Зарегистрироваться' : 'Войти' ?></button>
	</form>
	<p>
		<?= $register ? 'Уже есть аккаунт?' : 'Нет аккаунта?' ?>
		<a href="<?= $register ? '/login' : '/register' ?>"><?= $register ? 'Войти' : 'Зарегистрироваться' ?></a>
	</p>
</section>