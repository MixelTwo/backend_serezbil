<?php

declare(strict_types=1);

class User
{
	public const FIELDS = [
		'id' => ['integer'],
		'login' => ['text'],
		'email' => ['email'],
		'role' => ['enum', ['user', 'admin']],
	];

	public function __construct(private readonly PDO $db) {}

	public function findById(int $id): ?array
	{
		$query = $this->db->prepare('SELECT id, login, email, role FROM users WHERE id = ?');
		$query->execute([$id]);
		return $query->fetch() ?: null;
	}

	public function register(string $login, string $email, string $password): ?array
	{
		$query = $this->db->prepare('INSERT INTO users (login, email, password_hash) VALUES (?, ?, ?)
			ON CONFLICT DO NOTHING RETURNING id, login, email, role');
		$query->execute([$login, $email, password_hash($password, PASSWORD_BCRYPT)]);
		return $query->fetch() ?: null;
	}

	public function authenticate(string $email, string $password): ?array
	{
		$query = $this->db->prepare('SELECT id, login, email, role, password_hash FROM users WHERE email = ?');
		$query->execute([$email]);
		$user = $query->fetch();
		// чтобы по времени вычисления не подбирали
		$hash = $user['password_hash'] ?? '$2y$12$Y5sHBJAwgyQgWxIrlcjVke2955ffPY7cFIVCmBPFh8YxwStuqzHbu';
		if (!password_verify($password, $hash) || !$user) return null;
		unset($user['password_hash']);
		return $user;
	}
}
