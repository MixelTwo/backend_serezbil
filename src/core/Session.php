<?php

declare(strict_types=1);

require_once __DIR__ . '/ApiException.php';
require_once dirname(__DIR__) . '/model/User.php';

class Session
{
	public static function start(): void
	{
		if (session_status() !== PHP_SESSION_ACTIVE && !session_start([
			'cache_limiter' => '',
			'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
		])) throw new RuntimeException('Не удалось открыть сессию.');
		$_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
	}

	public static function user(User $users): ?array
	{
		if (!isset($_SESSION['user_id'])) return null;
		$user = $users->findById($_SESSION['user_id']);
		if (!$user) unset($_SESSION['user_id']);
		return $user;
	}

	public static function login(int $userId): void
	{
		if (!session_regenerate_id(true)) throw new RuntimeException('Не удалось обновить сессию.');
		$_SESSION = ['user_id' => $userId, 'csrf_token' => bin2hex(random_bytes(32))];
	}

	public static function logout(): void
	{
		if (!session_regenerate_id(true)) throw new RuntimeException('Не удалось обновить сессию.');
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
