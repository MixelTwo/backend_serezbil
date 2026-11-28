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

	public function uploadImage(int $id, mixed $file): array
	{
		if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE)
			throw new ApiException(422, 'image_required', 'Выберите изображение игры.');
		if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK)
			throw new ApiException(422, 'upload_failed', 'Не удалось загрузить изображение.');
		if (($file['size'] ?? 0) < 1 || ($file['size'] ?? 0) > 5 * 1024 * 1024)
			throw new ApiException(422, 'image_too_large', 'Изображение должно весить не более 5 МБ.');
		if (!is_string($file['tmp_name'] ?? null) || !is_uploaded_file($file['tmp_name']))
			throw new ApiException(422, 'upload_failed', 'Не удалось обработать загруженный файл.');

		$info = getimagesize($file['tmp_name']);
		$mime = $info['mime'] ?? null;
		$ext = match ($mime) {
			'image/png' => 'png',
			'image/jpeg' => 'jpg',
			'image/webp' => 'webp',
			default => null,
		};
		if ($ext === null)
			throw new ApiException(422, 'invalid_image', 'Поддерживаются только PNG, JPG и WEBP.');

		$current = $this->findRaw($id);
		$dir = self::imageDir();
		if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir))
			throw new RuntimeException('Не удалось создать каталог изображений.');

		$filename = 'game-' . $id . '-' . gmdate('YmdHis') . '.' . $ext;
		$target = $dir . '/' . $filename;
		if (!move_uploaded_file($file['tmp_name'], $target))
			throw new RuntimeException('Не удалось сохранить изображение.');

		$this->db->prepare('UPDATE games SET image_filename = ? WHERE id = ?')->execute([$filename, $id]);
		if (is_string($current['image_filename'] ?? null) && $current['image_filename'] !== '' && $current['image_filename'] !== $filename)
			@unlink($dir . '/' . $current['image_filename']);
		return $this->find($id);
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
