<?php

declare(strict_types=1);
ob_start();

require_once __DIR__ . '/core/DB.php';
require_once __DIR__ . '/core/ApiException.php';
require_once __DIR__ . '/controller/ApiController.php';
require_once __DIR__ . '/controller/PageController.php';
require_once __DIR__ . '/view/View.php';

$path = explode('?', $_SERVER['REQUEST_URI'], 2)[0] ?: '/';
$is_api_request = $path == '/api' || str_starts_with($path, '/api/');

try {
	$db = DB::connect();
	$controller = $is_api_request ? new ApiController($db) : new PageController($db);
	$controller->run($path, $_SERVER['REQUEST_METHOD']);
} catch (ApiException $error) {
	write_error($is_api_request, $error->status, $error->getMessage(), $error->errorCode);
} catch (Throwable $error) {
	error_log((string)$error);
	write_error($is_api_request, 500, 'Ошибка сервера', 'internal_error');
}

function write_error(bool $is_api_request, int $status, string $msg, string $code): void
{
	if (ob_get_level()) ob_clean();
	if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
	http_response_code($status);
	if ($status === 401) header('WWW-Authenticate: Session realm="Serezbil", login="/api/auth/login"');
	header('Cache-Control: no-store');
	if ($is_api_request) {
		header('Content-Type: application/json; charset=utf-8');
		$body = ['status' => $status, 'msg' => $msg, 'code' => $code];
		if ($_SERVER['REQUEST_METHOD'] !== 'HEAD')
			echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
	} else {
		header('Content-Type: text/html; charset=utf-8');
		if ($_SERVER['REQUEST_METHOD'] !== 'HEAD') View::renderError($status);
	}
}
