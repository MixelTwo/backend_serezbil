<?php

declare(strict_types=1);

require_once dirname(__DIR__, 1) . '/utils.php';

class PageController
{
	public function __construct(private readonly PDO $db) {}
	public function run(string $path, string $method): void
	{
		if ($method == 'HEAD') return;
		if ($method != 'GET') {
			header('Allow: GET, HEAD');
			http_response_code(405);
			return;
		}
		$view = $this->selectView($path);
		$this->renderView($view);
	}

	private function renderView(View $view)
	{
		header('Content-Type: text/html; charset=utf-8');
		require dirname(__DIR__, 1) . '/layout.php';
	}

	private function selectView(string $path): View
	{
		$path = str_rem_end($path, ".html");
		$path = str_rem_end($path, ".html");
		$path = str_rem_end($path, "/");

		if ($path == "/") return new View('main', 'Игры и сеансы');
		if ($path == "/about") return new View('about', 'О центре');
		return new View('404', 'Нет такой страницы');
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
