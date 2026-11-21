<?php

declare(strict_types=1);

require_once __DIR__ . '/api/_base.php';
require_once __DIR__ . '/ApiException.php';

final class Validate
{
    public static function arrayOf(mixed $value, string $field, string $type, mixed ...$args): array {
        if (!is_array($value) || !array_is_list($value))
            self::fail("Поле {$field}: требуется массив.");

        foreach ($value as $i => $item)
            $value[$i] = self::$type($item, "{$field}.{$i}", ...$args);

        return $value;
    }

    public static function integer(mixed $value, string $field, int $min = PHP_INT_MIN, int $max = PHP_INT_MAX): int
    {
        if (!is_int($value) || $value < $min || $value > $max)
            self::fail("Поле {$field}: требуется целое число от {$min} до {$max}.");
        return $value;
    }

    public static function text(mixed $value, string $field, int $min = 0, int $max = PHP_INT_MAX): string
    {
        if (!is_string($value) || !mb_check_encoding($value, 'UTF-8'))
            self::fail("Поле {$field}: требуется строка UTF-8.");
        if (str_contains($value, "\0"))
            self::fail("Поле {$field}: нулевой символ недопустим.");
        $value = trim($value);
        if (mb_strlen($value) < $min || mb_strlen($value) > $max)
            self::fail("Поле {$field}: длина от {$min} до {$max} символов.");
        return $value;
    }

    public static function boolean(mixed $value, string $field): bool
    {
        if (!is_bool($value))
            self::fail("Поле {$field}: требуется логическое значение.");
        return $value;
    }

    public static function number(mixed $value, string $field, float $min = -INF, float $max = INF): float
    {
        if ((!is_int($value) && !is_float($value))
            || !is_finite($value) || $value < $min || $value > $max
        )
            self::fail("Поле {$field}: недопустимое число.");
        return $value;
    }

    public static function enum(mixed $value, string $field, array $allowed): mixed
    {
        if (!in_array($value, $allowed, true))
            self::fail("Поле {$field}: недопустимое значение.");
        return $value;
    }

    public static function pattern(mixed $value, string $field, string $pattern): string
    {
        $value = self::text($value, $field);
        if (!preg_match($pattern, $value))
            self::fail("Поле {$field}: неверный формат.");
        return $value;
    }

    public static function email(mixed $value, string $field): string
    {
        $value = strtolower(self::text($value, $field, 3, 254));
        if (!filter_var($value, FILTER_VALIDATE_EMAIL))
            self::fail('Введите корректный адрес электронной почты.');
        return $value;
    }

    public static function fail(string $message): never
    {
        throw new ApiException(422, 'validation_failed', $message);
    }

    public static function validate(DataContract $contract, array $data): array
    {
        if ($contract->is_array) {
            if (!array_is_list($data)) self::fail('Ожидается массив объектов.');

            $item = new DataContract($contract->fields);

            return array_map(function ($value) use ($item) {
                if (!is_array($value)) self::fail('Ожидается объект.');
                return self::validate($item, $value);
            }, $data);
        }

        $result = [];
        foreach ($contract->fields as $field => $rule) {
            $optional = str_ends_with($field, '?');
            if ($optional) $field = substr($field, 0, -1);

            if (!array_key_exists($field, $data)) {
                if ($optional) continue;
                self::fail("Поле {$field} обязательно.");
            }

            $value = $data[$field];

            if ($rule instanceof DataContract) {
                if (!is_array($value)) self::fail("Поле {$field}: требуется массив или объект.");
                $result[$field] = self::validate($rule, $value);
                continue;
            }

            $type = $rule[0];
            $args = array_slice($rule, 1);
            $result[$field] = self::$type($value, $field, ...$args);
        }

        return $result;
    }
}
