<?php

declare(strict_types=1);

require_once __DIR__ . '/ApiBase.php';
require_once dirname(__DIR__, 2) . '/model/GameSession.php';

class ApiSessions extends ApiBase
{
	protected const BASE = '/sessions';
	private const FILTERS = ['game_id?' => ['integer', 1, 2147483647], 'date?' => ['text', 10, 10]];

	#[Route('', is_public: true)]
	#[DataContract(GameSession::FIELDS, is_array: true)]
	public function list(#[DataContract(self::FILTERS)] array $query): array
	{
		return (new GameSession($this->db))->all($query);
	}

	#[Route('/admin', is_admin: true)]
	#[DataContract(GameSession::FIELDS, is_array: true)]
	public function adminList(#[DataContract(self::FILTERS)] array $query): array
	{
		return (new GameSession($this->db))->all($query, true);
	}

	#[Route('', method: 'POST', is_admin: true, status: 201)]
	#[DataContract(GameSession::FIELDS)]
	public function create(#[DataContract(GameSession::INPUT)] array $body): array
	{
		return (new GameSession($this->db))->save($body);
	}

	#[Route('/{id}', method: 'PUT', is_admin: true)]
	#[DataContract(GameSession::FIELDS)]
	public function update(
		#[DataContract(['id' => ['integer', 1, 2147483647]])] array $params,
		#[DataContract(GameSession::INPUT)] array $body
	): array {
		return (new GameSession($this->db))->save($body, $params['id']);
	}

	#[Route('/{id}/cancel', method: 'POST', is_admin: true, status: 204)]
	public function cancel(#[DataContract(['id' => ['integer', 1, 2147483647]])] array $params): void
	{
		(new GameSession($this->db))->cancel($params['id']);
	}
}
