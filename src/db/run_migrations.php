<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/core/DB.php';

const MIGRATION_LOCK_ID = 4202601;
$appEnv = getenv('APP_ENV') ?: 'prod';

fwrite(STDOUT, "Start migrations\n");

$dir = __DIR__ . '/migrations';
if (!is_dir($dir)) throw new RuntimeException("Directory not found: $dir");
$files = glob($dir . '/*.sql');
if ($files === false) throw new RuntimeException("Cannot list migrations: $dir");

$db = DB::connect();

$db->exec('SELECT pg_advisory_lock(' . MIGRATION_LOCK_ID . ')');

try {
	$db->exec('CREATE TABLE IF NOT EXISTS schema_migrations (name text PRIMARY KEY)');

	foreach ($files as $file) {
		$name = basename($file);
		applyMigration($db, $name, $file);
	}

	if ($appEnv == 'dev') {
		applyMigration($db, '@seed', __DIR__ . '/seed.sql');
	}
} finally {
	$db->exec('SELECT pg_advisory_unlock(' . MIGRATION_LOCK_ID . ')');
}

fwrite(STDOUT, "End migrations\n");


function applyMigration(PDO $db, string $name, string $file): void
{
	$check = $db->prepare('SELECT 1 FROM schema_migrations WHERE name = :name');
	$check->execute(['name' => $name]);
	if ($check->fetchColumn()) return;

	fwrite(STDOUT, "Run migration \"$name\"\n");

	$sql = file_get_contents($file);
	if ($sql === false) throw new RuntimeException("Cannot read file: $file");

	$db->beginTransaction();
	try {
		$db->exec($sql);
		$insert = $db->prepare('INSERT INTO schema_migrations(name) VALUES (:name)');
		$insert->execute(['name' => $name]);
		$db->commit();
	} catch (Throwable $error) {
		if ($db->inTransaction()) $db->rollBack();
		throw $error;
	}
	fwrite(STDOUT, "Applied migration \"$name\"\n");
}
