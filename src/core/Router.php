<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/controller/api/ApiAuth.php';
require_once dirname(__DIR__) . '/controller/api/ApiGames.php';
require_once dirname(__DIR__) . '/controller/api/ApiZones.php';
require_once dirname(__DIR__) . '/controller/api/ApiSessions.php';
require_once dirname(__DIR__) . '/controller/api/ApiOrders.php';
require_once dirname(__DIR__) . '/controller/api/ApiTickets.php';

class Router
{
	public static function apiRoutes(): array
	{
		return array_merge(
			ApiAuth::getRoutes(),
			ApiGames::getRoutes(),
			ApiZones::getRoutes(),
			ApiSessions::getRoutes(),
			ApiOrders::getRoutes(),
			ApiTickets::getRoutes(),
		);
	}

	public static function match(string $path, array $routes): array
	{
		$matched = [];
		foreach ($routes as $route) {
			$parts = preg_split('/\{([a-z_]+)\}/', $route->template, -1, PREG_SPLIT_DELIM_CAPTURE);
			$regex = '';
			foreach ($parts as $i => $part)
				$regex .= $i % 2 ? '(?P<' . $part . '>[^/]+)' : preg_quote($part, '#');

			if (preg_match('#^' . $regex . '$#D', $path, $matches)) {
				$params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
				$matched[$route->method] = [$route, array_map('rawurldecode', $params)];
			}
		}
		return $matched;
	}
}
