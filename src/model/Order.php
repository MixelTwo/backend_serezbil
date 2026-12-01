<?php

declare(strict_types=1);

require_once __DIR__ . '/Ticket.php';

class Order
{
	public const FIELDS = [
		'id' => ['integer'],
		'session_id' => ['integer'],
		'game_title' => ['text'],
		'zone_name' => ['text'],
		'starts_at' => ['text'],
		'ends_at' => ['text'],
		'booking_mode' => ['enum', ['open', 'private']],
		'participants' => ['integer'],
		'price_minor' => ['integer'],
		'total_minor' => ['integer'],
		'status' => ['enum', ['pending', 'paid', 'cancelled', 'expired', 'refunded']],
		'created_at' => ['text'],
		'expires_at' => ['text'],
		'paid_at?' => ['text'],
	];

	public function __construct(private readonly PDO $db) {}

	public function all(int $userId): array
	{
		$query = $this->db->prepare("SELECT o.id, o.session_id, o.booking_mode, o.participants, o.price_minor, o.total_minor,
				CASE WHEN o.status = 'pending' AND o.expires_at <= now() THEN 'expired' ELSE o.status END AS status,
				o.created_at, o.expires_at, o.paid_at, s.starts_at, s.ends_at, g.title AS game_title, z.name AS zone_name
			FROM orders o
			JOIN sessions s ON s.id = o.session_id
			JOIN games g ON g.id = s.game_id
			JOIN zones z ON z.id = s.zone_id
			WHERE o.user_id = ?
			ORDER BY o.created_at DESC, o.id DESC
			");
		// Один снимок данных для заказов и билетов, даже при одновременной оплате.
		$this->db->beginTransaction();
		try {
			$this->db->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ, READ ONLY');
			$query->execute([$userId]);
			$orders = $query->fetchAll();
			$tickets = (new Ticket($this->db))->forUser($userId);
			$this->db->commit();
		} catch (Throwable $error) {
			$this->db->rollBack();
			throw $error;
		}
		foreach ($orders as &$order) {
			foreach (['created_at', 'expires_at', 'paid_at', 'starts_at', 'ends_at'] as $field) {
				if ($order[$field] === null) unset($order[$field]);
				else $order[$field] = (new DateTimeImmutable($order[$field]))->format(DATE_ATOM);
			}
			$order['tickets'] = $tickets[$order['id']] ?? [];
		}
		return $orders;
	}

	private function lockSession(int $id): array
	{
		$query = $this->db->prepare('SELECT * FROM sessions WHERE id = ? FOR UPDATE');
		$query->execute([$id]);
		return $query->fetch() ?: throw new ApiException(404, 'session_not_found', 'Сеанс не найден.');
	}

	private function expire(int $sessionId): void
	{
		$query = $this->db->prepare("UPDATE orders SET status = 'expired'
			WHERE session_id = ? AND status = 'pending' AND expires_at <= clock_timestamp()
			");
		$query->execute([$sessionId]);
	}

	public function create(int $userId, int $sessionId, int $participants): array
	{
		$this->db->beginTransaction();
		try {
			$session = $this->lockSession($sessionId);
			if ($session['status'] !== 'active') throw new ApiException(409, 'session_closed', 'Сеанс недоступен.');
			if ($participants < $session['min_players'] || $participants > $session['capacity'])
				throw new ApiException(422, 'invalid_participants', 'Недопустимое количество участников.');
			// Истёкшие брони не должны занимать места и мешать уникальному индексу закрытых сеансов.
			$this->expire($sessionId);
			$query = $this->db->prepare("SELECT coalesce(sum(participants), 0) FROM orders WHERE session_id = ? AND status IN ('pending', 'paid')");
			$query->execute([$sessionId]);
			$reserved = (int) $query->fetchColumn();
			$private = $session['booking_mode'] === 'private';
			if (($private && $reserved > 0) || $reserved + $participants > $session['capacity'])
				throw new ApiException(409, 'not_enough_places', 'Недостаточно свободных мест.');
			$total = $session['price_minor'] * ($private ? 1 : $participants);
			$query = $this->db->prepare("WITH stamp AS MATERIALIZED (SELECT clock_timestamp() AS at)
				INSERT INTO orders (user_id, session_id, booking_mode, participants, price_minor, total_minor, created_at, expires_at)
				SELECT ?, s.id, s.booking_mode, ?, s.price_minor, ?, stamp.at,
					least(stamp.at + interval '15 minutes', s.starts_at)
				FROM sessions s
				CROSS JOIN stamp
				WHERE s.id = ? AND s.starts_at > stamp.at RETURNING id
				");
			$query->execute([$userId, $participants, $total, $sessionId]);
			$order = $query->fetch();
			if (!$order) throw new ApiException(409, 'session_closed', 'Сеанс уже начался.');
			$this->db->commit();
			return $order;
		} catch (Throwable $error) {
			$this->db->rollBack();
			throw $error;
		}
	}

	// Сначала блокируется сеанс, затем изменяется заказ. Такой же порядок у остальных операций.
	private function lockOrder(int $userId, int $id): array
	{
		$query = $this->db->prepare('SELECT session_id FROM orders WHERE id = ? AND user_id = ?');
		$query->execute([$id, $userId]);
		$order = $query->fetch();
		if (!$order) throw new ApiException(404, 'order_not_found', 'Заказ не найден.');
		return $this->lockSession($order['session_id']);
	}

	public function pay(int $userId, int $id): void
	{
		$this->db->beginTransaction();
		try {
			$session = $this->lockOrder($userId, $id);
			if ($session['status'] !== 'active') throw new ApiException(409, 'session_closed', 'Сеанс недоступен.');
			$query = $this->db->prepare("WITH stamp AS MATERIALIZED (SELECT clock_timestamp() AS at)
				UPDATE orders o SET status = 'paid', paid_at = stamp.at FROM sessions s, stamp
				WHERE o.id = ? AND o.user_id = ? AND s.id = o.session_id AND o.status = 'pending'
				AND stamp.at < o.expires_at AND stamp.at < s.starts_at RETURNING o.participants");
			$query->execute([$id, $userId]);
			$order = $query->fetch();
			if (!$order) throw new ApiException(409, 'order_unavailable', 'Заказ уже оплачен, отменён или срок брони истёк.');
			(new Ticket($this->db))->issue($id, $order['participants']);
			$this->db->commit();
		} catch (Throwable $error) {
			$this->db->rollBack();
			throw $error;
		}
	}

	public function cancel(int $userId, int $id): void
	{
		$this->db->beginTransaction();
		try {
			$this->lockOrder($userId, $id);
			$query = $this->db->prepare("SELECT 1 FROM tickets WHERE order_id = ? AND status = 'used' LIMIT 1");
			$query->execute([$id]);
			if ($query->fetchColumn())
				throw new ApiException(409, 'order_has_used_tickets', 'Нельзя отменить заказ, если хотя бы один билет уже учтён.');
			$query = $this->db->prepare("WITH stamp AS MATERIALIZED (SELECT clock_timestamp() AS at)
				UPDATE orders o SET status = CASE WHEN o.status = 'paid' THEN 'refunded' ELSE 'cancelled' END
				FROM sessions s, stamp WHERE o.id = ? AND o.user_id = ? AND s.id = o.session_id
				AND stamp.at < s.starts_at AND (o.status = 'paid' OR (o.status = 'pending' AND stamp.at < o.expires_at))
				RETURNING o.status");
			$query->execute([$id, $userId]);
			$status = $query->fetchColumn();
			if (!$status) throw new ApiException(409, 'order_unavailable', 'Отменить этот заказ уже нельзя.');
			if ($status === 'refunded') (new Ticket($this->db))->voidOrder($id);
			$this->db->commit();
		} catch (Throwable $error) {
			$this->db->rollBack();
			throw $error;
		}
	}
}
