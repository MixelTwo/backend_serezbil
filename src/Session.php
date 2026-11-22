<?php

declare(strict_types=1);

require_once __DIR__ . '/ApiException.php';

class Session
{
	public static function start(): void
	{
		if (session_status() !== PHP_SESSION_ACTIVE && !session_start([
			'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
		])) throw new RuntimeException('Не удалось открыть сессию.');
		$_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
	}

	public static function user(PDO $db): ?array
	{
		if (!isset($_SESSION['user_id'])) return null;
		return ['id' => 1, 'login' => 'qwerty', 'email' => 'qwe@r.ty'];
		// $query = $db->prepare('SELECT id, login, email, role FROM users WHERE id = ?');
		// $query->execute([$_SESSION['user_id']]);
		// $user = $query->fetch();
		// if (!$user) unset($_SESSION['user_id']);
		// return $user ?: null;
	}

	public static function login(int $userId): void
	{
		session_regenerate_id(true);
		$_SESSION = ['user_id' => $userId, 'csrf_token' => bin2hex(random_bytes(32))];
	}

	public static function logout(): void
	{
		session_regenerate_id(true);
		$_SESSION = ['csrf_token' => bin2hex(random_bytes(32))];
	}

	public static function csrfToken(): string
	{
		return $_SESSION['csrf_token'];
	}

	public static function checkCsrf(): void
	{
		if (!hash_equals(self::csrfToken(), $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''))
			throw new ApiException(403, 'csrf_failed', 'Обновите страницу и повторите действие.');
	}
}
