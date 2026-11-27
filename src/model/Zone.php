<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/core/ApiException.php';

class Zone
{
	public const INPUT = [
		'name' => ['text', 1, 100],
		'capacity' => ['integer', 1, 100],
		'is_active' => ['boolean'],
	];
	public const FIELDS = ['id' => ['integer'], ...self::INPUT];

	public function __construct(private readonly PDO $db) {}

	public function all(): array
	{
		return $this->db->query('SELECT * FROM zones ORDER BY name')->fetchAll();
	}

	public function save(array $data, ?int $id = null): array
	{
		$this->db->beginTransaction();
		try {
			$values = [$data['name'], $data['capacity'], $data['is_active'] ? 'true' : 'false'];
			if ($id === null) {
				$query = $this->db->prepare('INSERT INTO zones (name, capacity, is_active) VALUES (?, ?, ?) RETURNING *');
			} else {
				$lock = $this->db->prepare('SELECT id FROM zones WHERE id = ? FOR UPDATE');
				$lock->execute([$id]);
				if (!$lock->fetch()) throw new ApiException(404, 'zone_not_found', 'Зал не найден.');
				$check = $this->db->prepare("SELECT 1 FROM sessions WHERE zone_id = ? AND status = 'active' AND ends_at > now() AND capacity > ? LIMIT 1");
				$check->execute([$id, $data['capacity']]);
				if ($check->fetch()) throw new ApiException(409, 'zone_capacity', 'В зале есть сеансы с большей вместимостью.');
				$query = $this->db->prepare('UPDATE zones SET name = ?, capacity = ?, is_active = ? WHERE id = ? RETURNING *');
				$values[] = $id;
			}
			$query->execute($values);
			$zone = $query->fetch();
			$this->db->commit();
			return $zone;
		} catch (Throwable $error) {
			$this->db->rollBack();
			if ($error instanceof PDOException && $error->getCode() === '23505')
				throw new ApiException(409, 'zone_exists', 'Зал с таким названием уже существует.');
			throw $error;
		}
	}
}
