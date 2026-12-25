<?php

/**
 * @package     Bee Framework
 * @license     GNU General Public License version 2 or later
 */

namespace Joomla\Plugin\System\Bee\Css;

\defined('_JEXEC') or die;

/**
 * Values typed in the admin end up in a CSS file: only safe values pass.
 */
final class Sanitize
{
    public static function color($value): string
    {
        $value = trim((string) $value);

        return preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6}|[0-9a-f]{8})$/i', $value) ? strtolower($value) : '';
    }

    /**
     * A CSS size: 16px, 1.5rem, 50%, clamp(2rem, 5vw, 3rem)... A plain number is a pixel size.
     */
    public static function size($value): string
    {
        $value = trim((string) $value);

        if ($value === '' || \strlen($value) > 120) {
            return '';
        }

        if (preg_match('/^\d+(\.\d+)?$/', $value)) {
            return $value === '0' ? '0' : $value . 'px';
        }

        return preg_match('/^[a-z0-9.,%()\s+\-*\/]+$/i', $value) ? $value : '';
    }

    /**
     * 1 to 4 sizes (padding / margin shorthand).
     */
    public static function spacing($value): string
    {
        $parts = preg_split('/\s+/', trim((string) $value), -1, PREG_SPLIT_NO_EMPTY);

        if (!$parts || \count($parts) > 4) {
            return '';
        }

        $parts = array_map([self::class, 'size'], $parts);

        return \in_array('', $parts, true) ? '' : implode(' ', $parts);
    }

    /**
     * Unitless number (line height).
     */
    public static function number($value): string
    {
        $value = trim((string) $value);

        return preg_match('/^\d+(\.\d+)?$/', $value) ? $value : self::size($value);
    }

    public static function weight($value): string
    {
        $value = trim((string) $value);

        return preg_match('/^[1-9]00$/', $value) ? $value : '';
    }

    public static function ident($value): string
    {
        $value = trim((string) $value);

        return preg_match('/^[a-z0-9][a-z0-9_-]*$/i', $value) ? $value : '';
    }

    public static function classes($value): string
    {
        return trim(preg_replace('/\s+/', ' ', preg_replace('/[^\w\- ]+/', '', (string) $value)));
    }

    public static function family($value): string
    {
        $value = trim((string) $value);

        return preg_match('/^[\p{L}\p{N} \-]+$/u', $value) ? $value : '';
    }

    /**
     * "#rrggbb" => "r, g, b" (for Bootstrap's *-rgb variables).
     */
    public static function rgb(string $hex): string
    {
        $hex = ltrim($hex, '#');

        if (\strlen($hex) === 3 || \strlen($hex) === 4) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }

        if (\strlen($hex) < 6) {
            return '';
        }

        return implode(', ', array_map('hexdec', str_split(substr($hex, 0, 6), 2)));
    }
}
