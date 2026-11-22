<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/Validate.php';
require_once dirname(__DIR__) . '/Session.php';
require_once dirname(__DIR__) . '/api/auth.php';
require_once dirname(__DIR__) . '/api/games.php';

class ApiController
{
	public function __construct(private readonly PDO $db) {}

	public function run(string $path, string $method): void
	{
		header('Cache-Control: no-store');
		$matched = $this->matchRoute(substr($path, 4));
		if (!$matched) throw new ApiException(404, 'route_not_found', 'Маршрут не найден.');

		$allow = array_keys($matched);
		if (isset($matched['GET'])) $allow[] = 'HEAD';
		$allow[] = 'OPTIONS';
		$allow = array_unique($allow);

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
		Session::start();
		header('X-CSRF-Token: ' . Session::csrfToken());
		if (!$route->is_public && !Session::user($this->db))
			throw new ApiException(401, 'authentication_required', 'Для этого действия необходимо войти.');
		if (!in_array($method, ['GET', 'HEAD'], true)) Session::checkCsrf();

		$args = [];
		foreach (['body', 'query', 'params'] as $name) {
			$contract = $route->$name;
			if ($contract === null) continue;
			$data = match ($name) {
				'body' => $this->readBody(),
				'query' => $_GET,
				'params' => $params,
			};
			if ($contract instanceof DataContract)
				$data = Validate::validate($contract, $data, $name !== 'body');
			elseif ($data instanceof stdClass)
				$data = get_object_vars($data);
			$args[$name] = $data;
		}

		$class = $route->class;
		$class_method = $route->class_method;
		$res = (new $class($this->db))->$class_method(...$args);
		header('X-CSRF-Token: ' . Session::csrfToken());
		session_write_close();
		$this->sendJson($res, $method);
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
				$params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
				$matched[$route->method] = [$route, array_map('rawurldecode', $params)];
			}
		}

		return $matched;
	}

	private function readBody(): stdClass | array
	{
		$type = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
		if ($type !== 'application/json') throw new ApiException(415, 'unsupported_media_type', 'Передайте JSON с Content-Type: application/json.');
		$raw = file_get_contents('php://input', false, null, 0, 65537);
		if ($raw === false) throw new RuntimeException('Не удалось прочитать тело запроса.');
		if (strlen($raw) > 65536) throw new ApiException(413, 'body_too_large', 'Тело запроса превышает допустимый размер.');
		try {
			$decoded = json_decode($raw, false, 32, JSON_THROW_ON_ERROR);
		} catch (JsonException) {
			throw new ApiException(400, 'invalid_json', 'Некорректный JSON в теле запроса.');
		}
		if (!$decoded instanceof stdClass && !is_array($decoded))
			throw new ApiException(422, 'validation_failed', 'В теле JSON требуется объект или массив.');
		return $decoded;
	}

	private function sendJson(mixed $data, string $method): void
	{
		http_response_code(200);
		header('Content-Type: application/json; charset=utf-8');
		if ($method === 'HEAD') return;
		echo json_encode(['data' => $data], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
	}
}
