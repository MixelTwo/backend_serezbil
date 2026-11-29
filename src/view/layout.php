<?php

declare(strict_types=1);

$title = $view->title ?? '';
if ($title) $title = 'Серезбил | ' . $title;
else $title = 'Серезбил';

$page = $view->view ?? '404';
$params = $view->params ?? [];
$config = ['page' => $page, 'user' => $user ?? null, 'params' => $params];

?>
<!doctype html>
<html lang="ru">

<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="csrf-token" content="<?= escape($csrfToken ?? '') ?>">
	<title><?= escape($title) ?></title>
	<link rel="icon" href="/favicon.svg" type="image/svg+xml">
	<link rel="stylesheet" href="/style.css">
	<script id="app-config" type="application/json">
		<?= json_encode($config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?>
	</script>
	<script type="module" src="/app.js"></script>
</head>

<body>
	<header>
		<div class="container">
			<a href="/" class="header__icon">
				<img src="/favicon.svg" alt="">
				<span>Серезбил</span>
			</a>
			<nav class="header__nav">
				<a href="/">Игры и сеансы</a>
				<a href="/about.html">О центре</a>
				<a href="/rules.html">Правила</a>
				<?php if ($user): ?>
					<a href="/orders">Мои заказы</a>
				<?php endif; ?>
				<?php if (($user['role'] ?? null) === 'admin'): ?>
					<a href="/admin">Управление</a>
				<?php endif; ?>
			</nav>
			<div class="header__account">
				<?php if ($user): ?>
					<span><?= escape($user['login']) ?><?= $user['role'] === 'admin' ? ' (админ)' : '' ?></span>
					<button type="button" id="logout">Выйти</button>
				<?php else: ?>
					<a href="/login">Войти</a>
					<a class="button" href="/register">Регистрация</a>
				<?php endif; ?>
			</div>
		</div>
	</header>
	<main class="container" id="main">
		<div id="global-message" class="notice" hidden></div>
		<?php require __DIR__ . '/' . $page . '.php'; ?>
	</main>
	<footer>
		<div class="container">
			<span>Серезбил · VR-центр</span>
			<a href="/rules.html">Правила посещения</a>
		</div>
	</footer>
</body>

</html>