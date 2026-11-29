<?php

declare(strict_types=1);

require_once __DIR__ . '/ApiBase.php';
require_once dirname(__DIR__, 2) . '/model/Order.php';
require_once dirname(__DIR__, 2) . '/core/Session.php';

class ApiOrders extends ApiBase
{
	protected const BASE = '/orders';
	private const ID = ['id' => ['integer', 1, 2147483647]];

	#[Route('')]
	#[DataContract([...Order::FIELDS, 'tickets' => new DataContract(Ticket::FIELDS, is_array: true)], is_array: true)]
	public function list(): array
	{
		return (new Order($this->db))->all($_SESSION['user_id']);
	}

	#[Route('', method: 'POST', status: 201)]
	#[DataContract(['id' => ['integer']])]
	public function create(#[DataContract([
		'session_id' => ['integer', 1, 2147483647],
		'participants' => ['integer', 1, 100],
	])] array $body): array
	{
		return (new Order($this->db))->create($_SESSION['user_id'], $body['session_id'], $body['participants']);
	}

	#[Route('/{id}/pay', method: 'POST', status: 204)]
	public function pay(#[DataContract(self::ID)] array $params): void
	{
		(new Order($this->db))->pay($_SESSION['user_id'], $params['id']);
	}

	#[Route('/{id}/cancel', method: 'POST', status: 204)]
	public function cancel(#[DataContract(self::ID)] array $params): void
	{
		(new Order($this->db))->cancel($_SESSION['user_id'], $params['id']);
	}
}
