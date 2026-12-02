<?php
declare(strict_types=1);

namespace Salud\Support;

/**
 * Utilidades de salida segura para HTML.
 */
final class Html
{
    public static function escape(?string $value): string
    {
        return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function selected(bool $condition): string
    {
        return $condition ? ' selected' : '';
    }

    public static function checked(bool $condition): string
    {
        return $condition ? ' checked' : '';
    }
}
