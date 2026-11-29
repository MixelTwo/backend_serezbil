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
	public const FIELDS = [
		'id' => ['integer'],
		...self::INPUT,
		'image_filename?' => ['text'],
		'image_url?' => ['text'],
	];

	public function __construct(private readonly PDO $db) {}

	public function all(bool $admin = false): array
	{
		$sql = 'SELECT g.* FROM games g';
		if (!$admin) $sql .= " WHERE g.is_active OR EXISTS (SELECT 1 FROM sessions s
			WHERE s.game_id = g.id AND s.status = 'active' AND s.starts_at > now())";
		$query = $this->db->query($sql . ' ORDER BY title');
		return array_map($this->format(...), $query->fetchAll());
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
		return $this->format($query->fetch() ?: throw new ApiException(404, 'game_not_found', 'Игра не найдена.'));
	}

	public function uploadImage(int $id, array $file): array
	{
		$info = @getimagesize($file['tmp_name']);
		$ext = match ($info['mime'] ?? null) {
			'image/png' => 'png',
			'image/jpeg' => 'jpg',
			'image/webp' => 'webp',
			default => null,
		};
		if ($ext === null)
			throw new ApiException(422, 'invalid_image', 'Поддерживаются только PNG, JPG и WEBP.');

		$dir = self::imageDir();
		$filename = 'game-' . $id . '-' . bin2hex(random_bytes(16)) . '.' . $ext;
		$target = $dir . '/' . $filename;
		$this->db->beginTransaction();
		try {
			$query = $this->db->prepare('SELECT * FROM games WHERE id = ? FOR UPDATE');
			$query->execute([$id]);
			$current = $query->fetch() ?: throw new ApiException(404, 'game_not_found', 'Игра не найдена.');
			if (!move_uploaded_file($file['tmp_name'], $target) || !chmod($target, 0644))
				throw new RuntimeException('Не удалось сохранить изображение.');
			$this->db->prepare('UPDATE games SET image_filename = ? WHERE id = ?')->execute([$filename, $id]);
			$currentImage = $current['image_filename'];
			$current['image_filename'] = $filename;
			$this->db->commit();
		} catch (Throwable $error) {
			if ($this->db->inTransaction()) $this->db->rollBack();
			if (is_file($target)) @unlink($target);
			throw $error;
		}
		if (is_string($currentImage))
			@unlink($dir . '/' . $currentImage);
		return $this->format($current);
	}

	private function findRaw(int $id): array
	{
		$query = $this->db->prepare('SELECT * FROM games WHERE id = ?');
		$query->execute([$id]);
		return $query->fetch() ?: throw new ApiException(404, 'game_not_found', 'Игра не найдена.');
	}

	public function find(int $id): array
	{
		return $this->format($this->findRaw($id));
	}

	private function format(array $game): array
	{
		if (is_string($game['image_filename'] ?? null) && $game['image_filename'] !== '')
			$game['image_url'] = '/uploads/games/' . rawurlencode($game['image_filename']);
		else unset($game['image_filename']);
		return $game;
	}

	private static function imageDir(): string
	{
		$dir = getenv('GAME_IMAGE_DIR');
		if (is_string($dir) && $dir !== '') return rtrim($dir, '/');
		throw new ApiException(500, 'internal_error', 'Ошибка сервера.');
	}
}
