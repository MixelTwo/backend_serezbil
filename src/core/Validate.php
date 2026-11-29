<?php

declare(strict_types=1);

require_once __DIR__ . '/DataContract.php';
require_once __DIR__ . '/ApiException.php';

final class Validate
{
    public static function arrayOf(mixed $value, string $field, string $type, mixed ...$args): array
    {
        return self::applyRule($value, $field, ['arrayOf', $type, ...$args], false);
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

    public static function password(mixed $value, string $field, int $min = 1): string
    {
        if (
            !is_string($value) || !mb_check_encoding($value, 'UTF-8') || str_contains($value, "\0")
            || mb_strlen($value) < $min
        )
            self::fail("Пароль должен содержать не менее {$min} символов и не содержать недопустимых символов.");
        if (strlen($value) > 72) self::fail("Пароль слишком длинный. Выберите более короткий пароль.");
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

    public static function file(mixed $value, string $field, int $max): array
    {
        if (!is_array($value) || !is_int($value['error'] ?? null))
            self::fail("Поле {$field}: требуется один файл.");
        if ($value['error'] === UPLOAD_ERR_INI_SIZE || $value['error'] === UPLOAD_ERR_FORM_SIZE)
            throw new ApiException(413, 'file_too_large', 'Файл превышает допустимый размер.');
        if (in_array($value['error'], [UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE, UPLOAD_ERR_EXTENSION], true))
            throw new RuntimeException('Ошибка сохранения загруженного файла.');
        if (
            $value['error'] !== UPLOAD_ERR_OK || !is_string($value['tmp_name'] ?? null)
            || !is_uploaded_file($value['tmp_name'])
        )
            self::fail("Поле {$field}: не удалось загрузить файл.");
        if ($value['size'] > $max)
            throw new ApiException(413, 'file_too_large', 'Файл превышает допустимый размер.');
        if ($value['size'] < 1) self::fail("Поле {$field}: файл пуст.");
        return $value;
    }

    public static function fail(string $message): never
    {
        throw new ApiException(422, 'validation_failed', $message);
    }

    public static function validate(DataContract $contract, mixed $data, bool $fromUrl = false): array
    {
        if ($contract->is_array) {
            if (!is_array($data) || !array_is_list($data)) self::fail('Ожидается массив объектов.');
            $item = new DataContract($contract->fields);
            return array_map(fn($value) => self::validate($item, $value, $fromUrl), $data);
        }

        if ($data instanceof stdClass) $data = get_object_vars($data);
        elseif (!is_array($data) || (array_is_list($data) && !($fromUrl && $data === [])))
            self::fail('Ожидается объект.');

        $result = [];
        foreach ($contract->fields as $field => $rule) {
            $optional = str_ends_with($field, '?');
            if ($optional) $field = substr($field, 0, -1);

            if (!array_key_exists($field, $data)) {
                if ($optional) continue;
                self::fail("Поле {$field} обязательно.");
            }

            $value = $data[$field];
            $result[$field] = $rule instanceof DataContract
                ? self::validate($rule, $value, $fromUrl)
                : self::applyRule($value, $field, $rule, $fromUrl);
        }
        return $result;
    }

    private static function applyRule(mixed $value, string $field, array $rule, bool $fromUrl): mixed
    {
        $type = $rule[0];
        $args = array_slice($rule, 1);
        if ($type === 'arrayOf') {
            if (!is_array($value) || !array_is_list($value))
                self::fail("Поле {$field}: требуется массив.");
            foreach ($value as $i => $item)
                $value[$i] = self::applyRule($item, "{$field}.{$i}", $args, $fromUrl);
            return $value;
        }
        if ($fromUrl && is_string($value)) {
            $value = match ($type) {
                'integer' => filter_var($value, FILTER_VALIDATE_INT, FILTER_NULL_ON_FAILURE),
                'number' => is_numeric($value) ? (float)$value : null,
                'boolean' => match ($value) {
                    '1', 'true' => true,
                    '0', 'false' => false,
                    default => null,
                },
                default => $value,
            };
        }
        return self::$type($value, $field, ...$args);
    }
}
