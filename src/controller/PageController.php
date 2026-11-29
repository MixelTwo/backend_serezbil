<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/core/utils.php';
require_once dirname(__DIR__) . '/core/Session.php';
require_once dirname(__DIR__) . '/view/View.php';

class PageController
{
	public function __construct(private readonly PDO $db) {}

	public function run(string $path, string $method): void
	{
		header('Cache-Control: no-store');
		$view = $this->selectView($path);
		if ($view->view === '404' && !in_array($method, ['GET', 'HEAD'], true)) throw new ApiException(404, 'page_not_found', 'Страница не найдена.');
		if ($method === 'OPTIONS') {
			header('Allow: GET, HEAD, OPTIONS');
			http_response_code(204);
			return;
		}
		if (!in_array($method, ['GET', 'HEAD'], true)) {
			header('Allow: GET, HEAD, OPTIONS');
			throw new ApiException(405, 'method_not_allowed', 'Метод не поддерживается.');
		}
		http_response_code($view->view === '404' ? 404 : 200);
		header('Content-Type: text/html; charset=utf-8');
		if ($method === 'HEAD' && !in_array($view->view, ['auth', 'admin', 'orders'], true)) return;

		Session::start();
		$user = Session::user(new User($this->db));
		$csrfToken = Session::csrfToken();
		session_write_close();
		if ($view->view === 'auth' && $user) {
			header('Location: /', true, 302);
			return;
		}
		if (in_array($view->view, ['admin', 'orders'], true)) {
			if (!$user) {
				header('Location: /login', true, 302);
				return;
			}
			if ($view->view === 'admin' && $user['role'] !== 'admin') throw new ApiException(403, 'access_denied', 'Недостаточно прав.');
		}
		if ($method !== 'HEAD') $view->render($user, $csrfToken);
	}

	private function selectView(string $path): View
	{
		$path = str_rem_end($path, ".html");
		$path = str_rem_end($path, ".php");
		$path = rtrim($path, '/') ?: '/';
		return match ($path) {
			'/' => new View('main', 'Игры и сеансы'),
			'/about' => new View('about', 'О центре'),
			'/rules' => new View('rules', 'Правила'),
			'/login' => new View('auth', 'Вход', ['mode' => 'login']),
			'/admin' => new View('admin', 'Управление центром'),
			'/orders' => new View('orders', 'Мои заказы'),
			'/register' => new View('auth', 'Регистрация', ['mode' => 'register']),
			default => new View('404', 'Нет такой страницы'),
		};
	}
}
