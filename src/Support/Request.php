<?php
declare(strict_types=1);

namespace Salud\Support;

/**
 * Lectura y normalización de parámetros de entrada.
 *
 * No accede a la base de datos ni persiste nada: el proyecto es de solo
 * lectura. Devolver null permite distinguir "no informado" de un valor válido.
 */
final class Request
{
    public static function text(string $key, int $maxLength = 255): ?string
    {
        $value = self::input($key);
        if (!is_string($value)) {
            return null;
        }

        $value = trim($value);
        $length = function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
        if ($value === '' || $length > $maxLength) {
            return null;
        }

        return $value;
    }

    public static function int(string $key): ?int
    {
        $value = self::text($key, 12);
        if ($value === null || preg_match('/^-?\d+$/', $value) !== 1) {
            return null;
        }

        return (int) $value;
    }

    public static function float(string $key): ?float
    {
        $value = self::text($key, 12);
        if ($value === null || preg_match('/^-?\d+(?:\.\d+)?$/', $value) !== 1) {
            return null;
        }

        return (float) $value;
    }

    public static function flag(string $key): bool
    {
        return self::text($key, 1) === '1';
    }

    /**
     * @param list<string> $allowed
     */
    public static function oneOf(string $key, array $allowed): ?string
    {
        $value = self::text($key, 32);

        return $value !== null && in_array($value, $allowed, true) ? $value : null;
    }

    private static function input(string $key): mixed
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

        return $method === 'POST' ? ($_POST[$key] ?? null) : ($_GET[$key] ?? null);
    }
}
