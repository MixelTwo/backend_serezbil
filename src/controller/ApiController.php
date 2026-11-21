<?php

declare(strict_types=1);

require_once dirname(__DIR__, 1) . '/Validate.php';
require_once dirname(__DIR__, 1) . '/api/auth.php';
require_once dirname(__DIR__, 1) . '/api/games.php';

class ApiController
{
	public function __construct(private readonly PDO $db) {}

	public function run(string $path, string $method): void
	{
		$matched = $this->matchRoute(substr($path, 4));
		if (!$matched) throw new ApiException(404, 'route_not_found', 'Маршрут не найден.');

		$allow = $matched;
		if (isset($matched['GET'])) $allow['HEAD'] ??= $matched['GET'];
		$allow = array_unique([...array_keys($allow), 'OPTIONS']);

		if ($method === 'OPTIONS') {
			header('Allow: ' . implode(', ', $allow));
			http_response_code(204);
			return;
		}

		$operation = $matched[$method] ?? ($method === 'HEAD' ? $matched['GET'] ?? null : null);

		if (!$operation) {
			header('Allow: ' . implode(', ', $allow));
			throw new ApiException(405, 'method_not_allowed', 'Этот HTTP-метод не поддерживается маршрутом.');
		}

		[$route, $params] = $operation;

		$user = null;
		if (!$route->is_public && !$user) throw new ApiException(401, 'authentication_required', 'Для этого действия необходимо войти.');

		$body = [];
		if ($route->body) {
			$body = $this->readBody();
			if ($route->body != true)
				Validate::validate($route->body, $body);
		}
	}

	private function matchRoute(string $path): array
	{
		$routes = array_merge(
			ApiAuth::getRoutes(),
			ApiGames::getRoutes(),
		);

		$matched = [];
		foreach ($routes as $route) {
			$regex = preg_replace('/\{([a-z_]+)\}/', '(?P<$1>[^/]+)', $route->template);
			if (preg_match('#^' . $regex . '$#D', $path, $matches)) {
				$matched[$route->method] = [
					$route,
					array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY),
				];
			}
		}

		return $matched;
	}

	private function readBody(bool $required = true): array
	{
		$raw = file_get_contents('php://input');
		if (!$required && $raw === '') return [];
		$type = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
		if ($type !== 'application/json') throw new ApiException(415, 'unsupported_media_type', 'Передайте JSON с Content-Type: application/json.');
		if (strlen($raw) > 65536) throw new ApiException(413, 'body_too_large', 'Тело запроса превышает допустимый размер.');
		try {
			$decoded = json_decode($raw, false, 32, JSON_THROW_ON_ERROR);
		} catch (\JsonException) {
			throw new ApiException(400, 'invalid_json', 'Некорректный JSON в теле запроса.');
		}
		if (!$decoded instanceof \stdClass) throw new ApiException(422, 'validation_failed', 'В теле JSON требуется объект.');
		return get_object_vars($decoded);
	}

	private function validateBody(DataContract $contract, array $body) {
		$fields = $contract->fields;
	}
}
