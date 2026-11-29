<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/core/Validate.php';
require_once dirname(__DIR__) . '/core/Session.php';
require_once dirname(__DIR__) . '/core/Router.php';

class ApiController
{
	public function __construct(private readonly PDO $db) {}

	public function run(string $path, string $method): void
	{
		header('Cache-Control: no-store');
		$matched = Router::match(substr($path, 4), Router::apiRoutes());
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
		if (!$route->is_public || $route->is_admin) {
			$user = Session::user(new User($this->db));
			if (!$user)
				throw new ApiException(401, 'authentication_required', 'Для этого действия необходимо войти.');
			if ($route->is_admin && $user['role'] !== 'admin')
				throw new ApiException(403, 'access_denied', 'Недостаточно прав для этого действия.');
		}
		if (!in_array($method, ['GET', 'HEAD'], true)) Session::checkCsrf();

		$args = [];
		foreach (['body', 'query', 'params', 'files'] as $name) {
			$contract = $route->$name;
			if ($contract === null) continue;
			$data = match ($name) {
				'body' => $this->readBody(),
				'query' => $_GET,
				'params' => $params,
				'files' => $this->readFiles(),
			};
			if ($contract instanceof DataContract)
				$data = Validate::validate($contract, $data, in_array($name, ['query', 'params'], true));
			elseif ($data instanceof stdClass)
				$data = get_object_vars($data);
			$args[$name] = $data;
		}

		$class = $route->class;
		$class_method = $route->class_method;
		$res = (new $class($this->db))->$class_method(...$args);
		header('X-CSRF-Token: ' . Session::csrfToken());
		session_write_close();
		$this->sendJson($res, $method, $route->status);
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

	private function readFiles(): stdClass
	{
		if ((int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 6 * 1024 * 1024)
			throw new ApiException(413, 'body_too_large', 'Тело запроса превышает допустимый размер.');
		$type = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
		if ($type !== 'multipart/form-data')
			throw new ApiException(415, 'unsupported_media_type', 'Передайте файл через multipart/form-data.');
		return (object) $_FILES;
	}

	private function sendJson(mixed $data, string $method, int $status): void
	{
		http_response_code($status);
		if ($status === 204) {
			header_remove('Content-Type');
			return;
		}
		header('Content-Type: application/json; charset=utf-8');
		if ($method === 'HEAD') return;
		echo json_encode(['data' => $data], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
	}
}
