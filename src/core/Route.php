<?php

declare(strict_types=1);

require_once __DIR__ . '/DataContract.php';

#[Attribute(Attribute::TARGET_METHOD | Attribute::TARGET_FUNCTION)]
class Route
{
	public string $class = '';
	public string $class_method = '';
	public DataContract | true | null $body = null;
	public DataContract | true | null $query = null;
	public DataContract | true | null $params = null;
	public DataContract | null $files = null;
	public DataContract | null $response = null;
	public bool $response_nullable = false;

	public function __construct(
		public string $template,
		public string $method = 'GET',
		public bool $is_public = false,
		public bool $is_admin = false,
		public int $status = 200,
	) {}
}
