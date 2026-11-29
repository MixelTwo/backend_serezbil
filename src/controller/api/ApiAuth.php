<?php

declare(strict_types=1);

require_once __DIR__ . '/ApiBase.php';
require_once dirname(__DIR__, 2) . '/core/Session.php';

class ApiAuth extends ApiBase
{
	protected const BASE = '/auth';

	#[Route('/session', method: 'GET', is_public: true)]
	#[DataContract(User::FIELDS)]
	public function getAuthSession(): ?array
	{
		return Session::user(new User($this->db));
	}

	#[Route('/register', method: 'POST', is_public: true, status: 201)]
	#[DataContract(User::FIELDS)]
	public function register(
		#[DataContract([
			'login' => ['text', 1, 100],
			'email' => ['email'],
			'password' => ['password', 8],
		])]
		array $body
	): array {
		$users = new User($this->db);
		if (Session::user($users))
			throw new ApiException(409, 'already_authenticated', 'Сначала выйдите из текущей учётной записи.');

		$user = $users->register($body['login'], $body['email'], $body['password']);
		if (!$user)
			throw new ApiException(409, 'user_exists', 'Этот логин или email уже используется.');

		Session::login($user['id']);
		return $user;
	}

	#[Route('/login', method: 'POST', is_public: true)]
	#[DataContract(User::FIELDS)]
	public function login(
		#[DataContract([
			'login' => ['text', 1, 100],
			'password' => ['password'],
		])]
		array $body
	): array {
		$users = new User($this->db);
		if (Session::user($users))
			throw new ApiException(409, 'already_authenticated', 'Сначала выйдите из текущей учётной записи.');

		$user = $users->authenticate($body['login'], $body['password']);
		if (!$user)
			throw new ApiException(401, 'invalid_credentials', 'Неверный логин или пароль.');

		Session::login($user['id']);
		return $user;
	}

	#[Route('/logout', method: 'POST', is_public: true, status: 204)]
	public function logout(): void
	{
		Session::logout();
	}
}
