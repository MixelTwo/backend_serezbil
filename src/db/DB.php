<?php

declare(strict_types=1);

class DB
{
	public static function connect(): PDO
	{
		$host = getenv('DB_HOST');
		$name = getenv('DB_NAME');
		$user = getenv('DB_USER');
		$pwd = getenv('DB_PASSWORD');
		$db = new PDO("pgsql:host={$host};dbname={$name}", $user, $pwd, [
			PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
			PDO::ATTR_EMULATE_PREPARES => false,
			PDO::ATTR_STRINGIFY_FETCHES => false,
			PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
		]);
		$db->exec("SET TIME ZONE 'UTC'");
		return $db;
	}
}
