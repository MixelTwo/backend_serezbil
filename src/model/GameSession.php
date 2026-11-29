<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/core/ApiException.php';

class GameSession
{
	public const INPUT = [
		'game_id' => ['integer', 1, 2147483647],
		'zone_id' => ['integer', 1, 2147483647],
		'starts_at' => ['text', 16, 16],
	];
	public const FIELDS = [
		'id' => ['integer'],
		'game_id' => ['integer'],
		'zone_id' => ['integer'],
		'game_title' => ['text'],
		'zone_name' => ['text'],
		'starts_at' => ['text'],
		'ends_at' => ['text'],
		'booking_mode' => ['enum', ['open', 'private']],
		'min_players' => ['integer'],
		'capacity' => ['integer'],
		'price_minor' => ['integer'],
		'status' => ['enum', ['active', 'cancelled']],
		'available' => ['integer'],
	];

	public function __construct(private readonly PDO $db) {}

	private static function date(string $value, string $format): DateTimeImmutable
	{
		$date = DateTimeImmutable::createFromFormat('!' . $format, $value, new DateTimeZone('Europe/Moscow'));
		if (!$date || $date->format($format) !== $value || (int) $date->format('Y') < 1)
			throw new ApiException(422, 'invalid_date', 'Некорректная дата или время.');
		return $date;
	}

	private function select(): string
	{
		return "SELECT s.*, g.title AS game_title, z.name AS zone_name,
			CASE WHEN s.status <> 'active' OR s.starts_at <= now() THEN 0
				WHEN s.booking_mode = 'private' AND reserved.places > 0 THEN 0
				ELSE greatest(0, s.capacity - reserved.places) END::integer AS available
			FROM sessions s JOIN games g ON g.id = s.game_id JOIN zones z ON z.id = s.zone_id
			CROSS JOIN LATERAL (SELECT coalesce(sum(participants), 0) AS places FROM orders o
				WHERE o.session_id = s.id AND (o.status = 'paid' OR (o.status = 'pending' AND o.expires_at > now()))) reserved";
	}

	public function all(array $filters = [], bool $admin = false): array
	{
		$where = [];
		$values = [];
		if (!$admin) $where[] = "s.status = 'active' AND s.starts_at > now()";
		if (isset($filters['game_id'])) {
			$where[] = 's.game_id = ?';
			$values[] = $filters['game_id'];
		}
		if (isset($filters['date'])) {
			$date = self::date($filters['date'], 'Y-m-d');
			$where[] = 's.starts_at >= ? AND s.starts_at < ?';
			$values[] = $date->format(DATE_ATOM);
			$values[] = $date->modify('+1 day')->format(DATE_ATOM);
		}
		$query = $this->db->prepare($this->select() . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY s.starts_at, s.id');
		$query->execute($values);
		return array_map(self::formatDates(...), $query->fetchAll());
	}

	private function find(int $id): array
	{
		$query = $this->db->prepare($this->select() . ' WHERE s.id = ?');
		$query->execute([$id]);
		return self::formatDates($query->fetch() ?: throw new ApiException(404, 'session_not_found', 'Сеанс не найден.'));
	}

	private static function formatDates(array $session): array
	{
		foreach (['starts_at', 'ends_at'] as $field)
			$session[$field] = (new DateTimeImmutable($session[$field]))->format(DATE_ATOM);
		return $session;
	}

	private function lockFuture(int $id): void
	{
		$query = $this->db->prepare('SELECT * FROM sessions WHERE id = ? FOR UPDATE');
		$query->execute([$id]);
		$session = $query->fetch();
		if (!$session) throw new ApiException(404, 'session_not_found', 'Сеанс не найден.');
		// Проверяем время уже после получения блокировки.
		$query = $this->db->prepare('SELECT starts_at > clock_timestamp() FROM sessions WHERE id = ?');
		$query->execute([$id]);
		if (!$query->fetchColumn() || $session['status'] !== 'active')
			throw new ApiException(409, 'session_closed', 'Изменять можно только предстоящие активные сеансы.');
	}

	public function save(array $data, ?int $id = null): array
	{
		$start = self::date($data['starts_at'], 'Y-m-d\TH:i');
		$this->db->beginTransaction();
		try {
			// Блокировки не позволяют менять параметры игры и зала во время создания сеанса.
			$query = $this->db->prepare('SELECT * FROM games WHERE id = ? AND is_active FOR SHARE');
			$query->execute([$data['game_id']]);
			$game = $query->fetch();
			$query = $this->db->prepare('SELECT * FROM zones WHERE id = ? AND is_active FOR SHARE');
			$query->execute([$data['zone_id']]);
			$zone = $query->fetch();
			if (!$game || !$zone) throw new ApiException(422, 'inactive_resource', 'Выберите активную игру и зал.');
			if ($game['max_players'] > $zone['capacity'])
				throw new ApiException(422, 'zone_capacity', 'Вместимость зала меньше максимального числа игроков.');
			if ($id !== null) {
				$this->lockFuture($id);
				$query = $this->db->prepare('SELECT 1 FROM orders WHERE session_id = ? LIMIT 1');
				$query->execute([$id]);
				if ($query->fetch()) throw new ApiException(409, 'session_has_orders', 'Сеанс с заказами нельзя редактировать.');
			}
			if ($start <= new DateTimeImmutable()) throw new ApiException(422, 'past_session', 'Начало сеанса должно быть в будущем.');
			$values = [
				$data['game_id'],
				$data['zone_id'],
				$start->format(DATE_ATOM),
				$start->modify('+' . $game['duration_minutes'] . ' minutes')->format(DATE_ATOM),
				$game['booking_mode'],
				$game['min_players'],
				$game['max_players'],
				$game['default_price_minor']
			];
			$sql = $id === null
				? 'INSERT INTO sessions (game_id, zone_id, starts_at, ends_at, booking_mode, min_players, capacity, price_minor)
					VALUES (?, ?, ?, ?, ?, ?, ?, ?) RETURNING id'
				: 'UPDATE sessions SET game_id = ?, zone_id = ?, starts_at = ?, ends_at = ?, booking_mode = ?, min_players = ?,
					capacity = ?, price_minor = ? WHERE id = ? AND starts_at > clock_timestamp() RETURNING id';
			if ($id !== null) $values[] = $id;
			$query = $this->db->prepare($sql);
			$query->execute($values);
			$savedId = $query->fetchColumn();
			if (!$savedId) throw new ApiException(409, 'session_closed', 'Сеанс уже начался.');
			$session = $this->find((int) $savedId);
			$this->db->commit();
			return $session;
		} catch (Throwable $error) {
			$this->db->rollBack();
			if ($error instanceof PDOException && $error->getCode() === '23P01')
				throw new ApiException(409, 'session_overlap', 'В это время зал уже занят.');
			throw $error;
		}
	}

	public function cancel(int $id): void
	{
		$this->db->beginTransaction();
		try {
			$this->lockFuture($id);
			$query = $this->db->prepare("SELECT 1 FROM orders WHERE session_id = ? AND
				(status = 'paid' OR (status = 'pending' AND expires_at > clock_timestamp())) LIMIT 1");
			$query->execute([$id]);
			if ($query->fetch()) throw new ApiException(409, 'session_has_orders', 'У сеанса есть действующие заказы.');
			$query = $this->db->prepare("UPDATE orders SET status = 'expired' WHERE session_id = ? AND status = 'pending' AND expires_at <= clock_timestamp()");
			$query->execute([$id]);
			$query = $this->db->prepare("UPDATE sessions SET status = 'cancelled' WHERE id = ? AND starts_at > clock_timestamp()");
			$query->execute([$id]);
			if (!$query->rowCount()) throw new ApiException(409, 'session_closed', 'Сеанс уже начался.');
			$this->db->commit();
		} catch (Throwable $error) {
			$this->db->rollBack();
			throw $error;
		}
	}
}
