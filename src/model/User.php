<?php

declare(strict_types=1);

class User
{
	public function __construct(private readonly PDO $db) {}

	public function findById(int $id): ?array
	{
		$query = $this->db->prepare('SELECT id, login, email, role FROM users WHERE id = ?');
		$query->execute([$id]);
		return $query->fetch() ?: null;
	}
}
