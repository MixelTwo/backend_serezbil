<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/core/ApiException.php';

class Game
{
	public const INPUT = [
		'title' => ['text', 1, 120],
		'description' => ['text', 1, 5000],
		'booking_mode' => ['enum', ['open', 'private']],
		'duration_minutes' => ['integer', 10, 240],
		'min_players' => ['integer', 1, 100],
		'max_players' => ['integer', 1, 100],
		'default_price_minor' => ['integer', 1, 10000000],
		'is_active' => ['boolean'],
	];
	public const FIELDS = ['id' => ['integer'], ...self::INPUT];

	public function __construct(private readonly PDO $db) {}

	public function all(bool $admin = false): array
	{
		$sql = 'SELECT g.* FROM games g';
		if (!$admin) $sql .= " WHERE g.is_active OR EXISTS (SELECT 1 FROM sessions s
			WHERE s.game_id = g.id AND s.status = 'active' AND s.starts_at > now())";
		return $this->db->query($sql . ' ORDER BY title')->fetchAll();
	}

	public function save(array $data, ?int $id = null): array
	{
		if ($data['min_players'] > $data['max_players'] || ($data['booking_mode'] === 'open' && $data['min_players'] !== 1))
			throw new ApiException(422, 'invalid_players', 'Проверьте количество игроков. Для открытой игры минимум — 1.');
		$values = [
			$data['title'],
			$data['description'],
			$data['booking_mode'],
			$data['duration_minutes'],
			$data['min_players'],
			$data['max_players'],
			$data['default_price_minor'],
			$data['is_active'] ? 'true' : 'false'
		];
		$sql = $id === null
			? 'INSERT INTO games (title, description, booking_mode, duration_minutes, min_players, max_players, default_price_minor, is_active)
				VALUES (?, ?, ?, ?, ?, ?, ?, ?) RETURNING *'
			: 'UPDATE games SET title = ?, description = ?, booking_mode = ?, duration_minutes = ?, min_players = ?,
				max_players = ?, default_price_minor = ?, is_active = ? WHERE id = ? RETURNING *';
		if ($id !== null) $values[] = $id;
		try {
			$query = $this->db->prepare($sql);
			$query->execute($values);
		} catch (PDOException $error) {
			if ($error->getCode() === '23505') throw new ApiException(409, 'game_exists', 'Игра с таким названием уже существует.');
			throw $error;
		}
		return $query->fetch() ?: throw new ApiException(404, 'game_not_found', 'Игра не найдена.');
	}
}
