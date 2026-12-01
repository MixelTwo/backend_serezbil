<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/core/Route.php';

abstract class ApiBase
{
	protected const BASE = '';
	public function __construct(protected readonly PDO $db) {}

	public static function getRoutes(): array
	{
		$reflection = new ReflectionClass(static::class);
		$methods = $reflection->getMethods(ReflectionMethod::IS_PUBLIC);

		$routes = [];
		foreach ($methods as $method) {
			$attributes = $method->getAttributes(Route::class);
			if (!$attributes) continue;

			foreach ($attributes as $attribute) {
				$route = $attribute->newInstance();
				$route->template = static::BASE . $route->template;
				$route->class = static::class;
				$route->class_method = $method->getName();
				$response = $method->getAttributes(DataContract::class);
				$route->response = $response ? $response[0]->newInstance() : null;
				$route->response_nullable = $method->getReturnType()?->allowsNull() ?? false;
				foreach ($method->getParameters() as $param) {
					$name = $param->getName();
					if (!in_array($name, ['body', 'query', 'params', 'files'], true))
						throw new LogicException("Неизвестный параметр обработчика: {$name}");
					$attrs = $param->getAttributes(DataContract::class);
					if ($name === 'files' && !$attrs) throw new LogicException('Для файлов требуется DataContract.');
					$route->$name = $attrs ? $attrs[0]->newInstance() : true;
				}
				$routes[] = $route;
			}
		}
		return $routes;
	}
}
