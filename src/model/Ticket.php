<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/core/ApiException.php';

class Ticket
{
	public const FIELDS = [
		'number' => ['integer'],
		'code' => ['text'],
		'status' => ['enum', ['valid', 'used', 'void']],
		'checked_in_at?' => ['text'],
	];
	public const CHECK_IN_FIELDS = [
		'order_id' => ['integer'],
		'number' => ['integer'],
		'game_title' => ['text'],
		'zone_name' => ['text'],
		'login' => ['text'],
		'checked_in_at' => ['text'],
	];

	public function __construct(private readonly PDO $db) {}

	public function issue(int $orderId, int $participants): void
	{
		$query = $this->db->prepare('INSERT INTO tickets (order_id, number)
			SELECT ?, n FROM generate_series(1, CAST(? AS integer)) AS n');
		$query->execute([$orderId, $participants]);
	}

	public function voidOrder(int $orderId): void
	{
		$query = $this->db->prepare("UPDATE tickets SET status = 'void' WHERE order_id = ? AND status = 'valid'");
		$query->execute([$orderId]);
	}

	public function forUser(int $userId): array
	{
		$query = $this->db->prepare('SELECT t.order_id, t.number, t.code, t.status, t.checked_in_at
			FROM tickets t JOIN orders o ON o.id = t.order_id WHERE o.user_id = ? ORDER BY t.number');
		$query->execute([$userId]);
		$result = [];
		foreach ($query->fetchAll() as $ticket) {
			$id = $ticket['order_id'];
			unset($ticket['order_id']);
			if ($ticket['checked_in_at'] === null) unset($ticket['checked_in_at']);
			else $ticket['checked_in_at'] = (new DateTimeImmutable($ticket['checked_in_at']))->format(DATE_ATOM);
			$result[$id][] = $ticket;
		}
		return $result;
	}

	public function checkIn(string $code): array
	{
		$this->db->beginTransaction();
		try {
			// Общая блокировка сеанса для оплаты, отмены и учёта.
			$query = $this->db->prepare('SELECT s.id FROM sessions s JOIN orders o ON o.session_id = s.id
				JOIN tickets t ON t.order_id = o.id WHERE t.code = ? FOR UPDATE OF s');
			$query->execute([$code]);
			if (!$query->fetch()) throw new ApiException(404, 'ticket_not_found', 'Билет не найден.');
			$query = $this->db->prepare("WITH stamp AS MATERIALIZED (SELECT clock_timestamp() AS at)
				UPDATE tickets t SET status = 'used', checked_in_at = stamp.at
				FROM orders o
				JOIN sessions s ON s.id = o.session_id
				JOIN games g ON g.id = s.game_id
				JOIN zones z ON z.id = s.zone_id
				JOIN users u ON u.id = o.user_id
				CROSS JOIN stamp
				WHERE t.code = ? AND t.order_id = o.id AND t.status = 'valid' AND o.status = 'paid'
				AND s.status = 'active' AND stamp.at >= s.starts_at AND stamp.at < s.ends_at
				RETURNING t.order_id, t.number, g.title AS game_title, z.name AS zone_name, u.login, t.checked_in_at");
			$query->execute([$code]);
			$ticket = $query->fetch();
			if (!$ticket) throw new ApiException(409, 'ticket_unavailable', 'Билет уже использован, отменён или не действует в это время.');
			$ticket['checked_in_at'] = (new DateTimeImmutable($ticket['checked_in_at']))->format(DATE_ATOM);
			$this->db->commit();
			return $ticket;
		} catch (Throwable $error) {
			$this->db->rollBack();
			throw $error;
		}
	}
}
