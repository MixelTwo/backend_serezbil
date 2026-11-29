<?php

declare(strict_types=1);

require_once __DIR__ . '/ApiBase.php';
require_once dirname(__DIR__, 2) . '/model/Ticket.php';

class ApiTickets extends ApiBase
{
	protected const BASE = '/tickets';

	#[Route('/check-in', method: 'POST', is_admin: true)]
	#[DataContract(Ticket::CHECK_IN_FIELDS)]
	public function checkIn(#[DataContract([
		'code' => ['pattern', '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/iD'],
	])] array $body): array
	{
		return (new Ticket($this->db))->checkIn($body['code']);
	}
}
