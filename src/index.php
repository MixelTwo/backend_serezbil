<?php

declare(strict_types=1);
ob_start();

require_once __DIR__ . '/db/DB.php';
require_once __DIR__ . '/ApiException.php';
require_once __DIR__ . '/controller/ApiController.php';
require_once __DIR__ . '/controller/PageController.php';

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
	header('Cache-Control: no-store');
	if ($is_api_request) {
		header('Content-Type: application/json; charset=utf-8');
		$body = ['status' => $status, 'msg' => $msg, 'code' => $code];
		if ($_SERVER['REQUEST_METHOD'] !== 'HEAD')
			echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
	} else {
		header('Content-Type: text/html; charset=utf-8');
		$title = match ($status) {
			400 => 'Некорректный запрос',
			401 => 'Необходим вход',
			403 => 'Доступ запрещён',
			404 => 'Не найдено',
			405 => 'Метод не поддерживается',
			409 => 'Конфликт состояния',
			413 => 'Слишком большое тело запроса',
			415 => 'Неверный формат',
			422 => 'Ошибка проверки данных',
			501 => 'Не реализовано',
			default => 'Ошибка сервера'
		};
		if ($_SERVER['REQUEST_METHOD'] !== 'HEAD')
			echo '<!doctype html><html lang="ru"><meta charset="utf-8"><title>Ошибка</title><h1>Ошибка ' . $status . '</h1><p>' . $title . '</p></html>';
	}
}
