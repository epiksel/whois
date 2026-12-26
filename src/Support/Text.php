<?php

declare(strict_types=1);

namespace Epiksel\Whois\Support;

/**
 * Small, dependency free string helpers shared by the library.
 */
final class Text
{
    private function __construct() {
    }

    /**
     * Converts a WHOIS answer to UTF-8 without ever returning `false`.
     *
     * Registries answer in UTF-8, ISO-8859-1/9, Windows-1254 or raw binary;
     * the result is always valid UTF-8 so it can be echoed or stored safely.
     */
    public static function toUtf8(string $value): string {
        if ($value === '') {
            return '';
        }

        if (mb_check_encoding($value, 'UTF-8')) {
            return self::stripInvalidUtf8($value);
        }

        $detected = mb_detect_encoding($value, ['UTF-8', 'ISO-8859-9', 'ISO-8859-1', 'Windows-1254', 'ASCII'], true);

        if ($detected !== false && $detected !== 'UTF-8') {
            $converted = @mb_convert_encoding($value, 'UTF-8', $detected);

            if (is_string($converted)) {
                return self::stripInvalidUtf8($converted);
            }
        }

        $converted = @iconv('UTF-8', 'UTF-8//IGNORE', $value);

        if (is_string($converted)) {
            return $converted;
        }

        return self::stripInvalidUtf8($value);
    }

    /**
     * Collapses every whitespace run into a single space and trims the result.
     */
    public static function collapseWhitespace(string $value): string {
        return trim((string) preg_replace('/\s+/u', ' ', $value));
    }

    private static function stripInvalidUtf8(string $value): string {
        $clean = @iconv('UTF-8', 'UTF-8//IGNORE', $value);

        return is_string($clean) ? $clean : $value;
    }
}
