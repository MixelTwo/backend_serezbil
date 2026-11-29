<?php

declare(strict_types=1);

require_once __DIR__ . '/ApiBase.php';
require_once dirname(__DIR__, 2) . '/model/Zone.php';

class ApiZones extends ApiBase
{
	protected const BASE = '/zones';

	#[Route('', is_admin: true)]
	#[DataContract(Zone::FIELDS, is_array: true)]
	public function list(): array
	{
		return (new Zone($this->db))->all();
	}

	#[Route('', method: 'POST', is_admin: true, status: 201)]
	#[DataContract(Zone::FIELDS)]
	public function create(#[DataContract(Zone::INPUT)] array $body): array
	{
		return (new Zone($this->db))->save($body);
	}

	#[Route('/{id}', method: 'PUT', is_admin: true)]
	#[DataContract(Zone::FIELDS)]
	public function update(
		#[DataContract(['id' => ['integer', 1, 2147483647]])] array $params,
		#[DataContract(Zone::INPUT)] array $body
	): array {
		return (new Zone($this->db))->save($body, $params['id']);
	}
}
