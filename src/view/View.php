<?php

declare(strict_types=1);

class View
{
	public function __construct(
		public readonly string $view,
		public readonly string $title,
		public readonly array $params = [],
	) {}

	public function render(?array $user, string $csrfToken): void
	{
		$view = $this;
		require __DIR__ . '/layout.php';
	}

	public static function renderError(int $status): void
	{
		require __DIR__ . '/error.php';
	}
}

function escape(mixed $value): string
{
	return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
