<?php

declare(strict_types=1);

#[Attribute(Attribute::TARGET_PARAMETER | Attribute::TARGET_METHOD)]
class DataContract
{
	public function __construct(public array $fields, public bool $is_array = false) {}
}
