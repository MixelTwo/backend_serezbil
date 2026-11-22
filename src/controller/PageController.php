<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/utils.php';
require_once dirname(__DIR__) . '/Session.php';

class PageController
{
	public function __construct(private readonly PDO $db) {}

	public function run(string $path, string $method): void
	{
		header('Cache-Control: no-store');
		if (!in_array($method, ['GET', 'HEAD'], true)) {
			header('Allow: GET, HEAD');
			throw new ApiException(405, 'method_not_allowed', 'Метод не поддерживается.');
		}
		$view = $this->selectView($path);
		http_response_code($view->view === '404' ? 404 : 200);
		header('Content-Type: text/html; charset=utf-8');
		if ($method === 'HEAD') return;

		Session::start();
		$user = Session::user($this->db);
		$csrfToken = Session::csrfToken();
		session_write_close();
		require dirname(__DIR__) . '/layout.php';
	}

	private function selectView(string $path): View
	{
		$path = str_rem_end($path, ".html");
		$path = str_rem_end($path, ".php");
		$path = rtrim($path, '/') ?: '/';
		return match ($path) {
			'/' => new View('main', 'Игры и сеансы'),
			'/about' => new View('about', 'О центре'),
			default => new View('404', 'Нет такой страницы'),
		};
	}
}

class View
{
	public function __construct(
		public readonly string $view,
		public readonly string $title,
		public readonly array $params = [],
	) {}
}
