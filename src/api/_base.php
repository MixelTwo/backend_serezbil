<?php

declare(strict_types=1);

class ApiBase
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
				foreach ($method->getParameters() as $param) {
					$name = $param->getName();
					if (!in_array($name, ['body', 'query', 'params'], true))
						throw new LogicException("Неизвестный параметр обработчика: {$name}");
					$attrs = $param->getAttributes(DataContract::class);
					$route->$name = $attrs ? $attrs[0]->newInstance() : true;
				}
				$routes[] = $route;
			}
		}
		return $routes;
	}
}

#[Attribute(Attribute::TARGET_METHOD | Attribute::TARGET_FUNCTION)]
class Route
{
	public string $class = '';
	public string $class_method = '';
	public DataContract | true | null $body = null;
	public DataContract | true | null $query = null;
	public DataContract | true | null $params = null;
	public DataContract | null $response = null;

	public function __construct(
		public string $template,
		public string $method = 'GET',
		public bool $is_public = false,
	) {}
}

#[Attribute(Attribute::TARGET_PARAMETER | Attribute::TARGET_METHOD)]
class DataContract
{
	public function __construct(public array $fields, public bool $is_array = false) {}
}
