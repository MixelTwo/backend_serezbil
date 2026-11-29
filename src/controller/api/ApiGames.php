<?php

declare(strict_types=1);

require_once __DIR__ . '/ApiBase.php';
require_once dirname(__DIR__, 2) . '/model/Game.php';

class ApiGames extends ApiBase
{
	protected const BASE = '/games';

	#[Route('', is_public: true)]
	#[DataContract(Game::FIELDS, is_array: true)]
	public function list(): array
	{
		return (new Game($this->db))->all();
	}

	#[Route('/admin', is_admin: true)]
	#[DataContract(Game::FIELDS, is_array: true)]
	public function adminList(): array
	{
		return (new Game($this->db))->all(true);
	}

	#[Route('', method: 'POST', is_admin: true, status: 201)]
	#[DataContract(Game::FIELDS)]
	public function create(#[DataContract(Game::INPUT)] array $body): array
	{
		return (new Game($this->db))->save($body);
	}

	#[Route('/{id}', method: 'PUT', is_admin: true)]
	#[DataContract(Game::FIELDS)]
	public function update(
		#[DataContract(['id' => ['integer', 1, 2147483647]])] array $params,
		#[DataContract(Game::INPUT)] array $body
	): array {
		return (new Game($this->db))->save($body, $params['id']);
	}

	#[Route('/{id}/image', method: 'POST', is_admin: true)]
	#[DataContract(Game::FIELDS)]
	public function uploadImage(
		#[DataContract(['id' => ['integer', 1, 2147483647]])] array $params,
		#[DataContract(['image' => ['file', 5 * 1024 * 1024]])] array $files
	): array {
		return (new Game($this->db))->uploadImage($params['id'], $files['image']);
	}
}
