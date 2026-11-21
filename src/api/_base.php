<?php

class ApiBase
{
	protected const BASE = '';
	public function __construct(protected readonly PDO $db) {}

	static public function getRoutes()
	{
		$reflection = new ReflectionClass(static::class);
		$methods = $reflection->getMethods(ReflectionMethod::IS_PUBLIC);

		$routes = [];
		foreach ($methods as $method) {
			$attributes = $method->getAttributes(Route::class);
			if (empty($attributes)) continue;

			$parameters = $method->getParameters();
			$body = null;
			foreach ($parameters as $param) {
				if ($param->getName() == 'body') {
					$body = true;
					$attrs = $param->getAttributes(DataContract::class);
					if (empty($attrs)) continue;
					$body = $attrs[0]->newInstance();
				}
			}

			foreach ($attributes as $attribute) {
				$route = $attribute->newInstance();
				$route->template = static::BASE . $route->template;
				$route->class = static::class;
				$route->body = $body;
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
	public DataContract | true | null $body = null;

	public function __construct(
		public string $template,
		public string $method = 'GET',
		public bool $is_public = false,
	) {}
}

#[Attribute(Attribute::TARGET_PARAMETER)]
class DataContract
{
	public function __construct(public array $fields, public bool $is_array = false) {}
}
