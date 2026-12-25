<?php

/**
 * @package     Bee Framework
 * @license     GNU General Public License version 2 or later
 */

namespace Joomla\Plugin\System\Bee\Css;

\defined('_JEXEC') or die;

/**
 * Preset scales of the Elements tab: users pick a step, never type a size. The steps and their values come
 * from bee.json of the template ("scales"), so a template can retune them; a style stores the step name.
 *
 *     "scales": {
 *       "radius":  {"none": 0, "2xs": 2, "xs": 4, "sm": 6, "md": 8, "lg": 12, "xl": 16, "2xl": 24, "3xl": 32, "pill": 9999},
 *       "control": {
 *         "steps": [{"h": 20, "fs": 12, "px": 8, "px-input": 6}, {"h": 24, ...}, ... {"h": 80, ...}],
 *         "sizes": [20, 24, 30, 32, 36, 40, 48, 56, 64]
 *       },
 *       "defaults": {"radius": "md", "control": "40"}
 *     }
 *
 * Control sizes: one ladder of steps, the style picks its base height on it (sizes; the dropdown shows the
 * heights, the style stores the height: "40"). The size
 * classes are relative to that base: .btn / .btn-md = the base, .btn-sm one step lower, .btn-lg one higher,
 * and so on (RELATIVE); at the ends of the ladder they stop at its first / last step.
 *
 * Values are px, even numbers only. Radius is written in px, control sizes in rem (they follow the
 * browser font size). Every CSS variable is written by the Generator (style CSS), the template SCSS only
 * uses them: see templates/<tpl>/scss/utilities/_utilities.scss for the classes.
 */
final class Scale
{
    public const RADIUS = [
        'none' => 0, '2xs' => 2, 'xs' => 4, 'sm' => 6, 'md' => 8, 'lg' => 12, 'xl' => 16, '2xl' => 24, '3xl' => 32, 'pill' => 9999,
    ];

    public const LADDER = [
        ['h' => 20, 'fs' => 12, 'px' => 8,  'px-input' => 6],
        ['h' => 24, 'fs' => 12, 'px' => 8,  'px-input' => 8],
        ['h' => 30, 'fs' => 14, 'px' => 12, 'px-input' => 10],
        ['h' => 32, 'fs' => 14, 'px' => 12, 'px-input' => 10],
        ['h' => 36, 'fs' => 14, 'px' => 14, 'px-input' => 12],
        ['h' => 40, 'fs' => 16, 'px' => 16, 'px-input' => 12],
        ['h' => 48, 'fs' => 16, 'px' => 20, 'px-input' => 14],
        ['h' => 56, 'fs' => 18, 'px' => 24, 'px-input' => 16],
        ['h' => 64, 'fs' => 20, 'px' => 28, 'px-input' => 18],
        ['h' => 72, 'fs' => 22, 'px' => 32, 'px-input' => 20],
        ['h' => 80, 'fs' => 24, 'px' => 36, 'px-input' => 22],
    ];

    /**
     * Base heights users can pick (steps of the ladder).
     */
    public const SIZES = [20, 24, 30, 32, 36, 40, 48, 56, 64];

    /**
     * Sizes saved by name before the dropdown showed heights (Bee 2.1 beta).
     */
    public const LEGACY_SIZES = ['sm' => 32, 'md' => 40, 'lg' => 48];

    /**
     * Size classes (.btn-xs ... .btn-xxl, .form-control-*, .input-group-*, .bee-ctl-*): steps from the base.
     */
    public const RELATIVE = ['xs' => -2, 'sm' => -1, 'md' => 0, 'lg' => 1, 'xl' => 2, 'xxl' => 3];

    /**
     * Section spacing (Layout tab > section settings: padding top / bottom), px. Smaller on phones
     * (--bee-space-scale, template SCSS).
     */
    public const SPACE = ['none' => 0, '3xs' => 8, '2xs' => 12, 'xs' => 16, 'sm' => 32, 'md' => 48, 'lg' => 64, 'xl' => 96];

    public const DEFAULTS = ['radius' => 'md', 'control' => '40'];

    /**
     * Height of a touch target (pointer: coarse): small controls grow to it on phones / tablets.
     */
    public const TOUCH = 44;

    /**
     * Radius steps in order: name => px.
     *
     * @return  array<string, int>
     */
    public static function radius(array $manifest): array
    {
        $scale = (array) ($manifest['scales']['radius'] ?? []);
        $out   = [];

        foreach ($scale ?: self::RADIUS as $name => $px) {
            if (Sanitize::ident((string) $name) && is_numeric($px)) {
                $out[(string) $name] = max(0, (int) $px);
            }
        }

        return $out ?: self::RADIUS;
    }

    /**
     * Section spacing steps in order: name => px.
     *
     * @return  array<string, int>
     */
    public static function space(array $manifest): array
    {
        $out = [];

        foreach ((array) ($manifest['scales']['space'] ?? []) ?: self::SPACE as $name => $px) {
            if (Sanitize::ident((string) $name) && is_numeric($px)) {
                $out[(string) $name] = max(0, (int) $px);
            }
        }

        return $out ?: self::SPACE;
    }

    /**
     * The control ladder, lowest first: [h, fs, px, px-input] (px).
     *
     * @return  list<array{h: int, fs: int, px: int, px-input: int}>
     */
    public static function ladder(array $manifest): array
    {
        $scale = (array) ($manifest['scales']['control'] ?? []);
        // Bee 2.1 beta: {"sm": {"h": 36, ...}, "md": {...}}, each size was a step.
        $steps = isset($scale['steps']) ? (array) $scale['steps'] : array_values(array_filter($scale, 'is_array'));
        $out   = [];

        foreach ($steps as $values) {
            $values = (array) $values;

            if (isset($values['h'], $values['fs'], $values['px'])) {
                $out[(int) $values['h']] = [
                    'h'        => (int) $values['h'],
                    'fs'       => (int) $values['fs'],
                    'px'       => (int) $values['px'],
                    'px-input' => (int) ($values['px-input'] ?? $values['px']),
                ];
            }
        }

        ksort($out);

        return array_values($out) ?: self::LADDER;
    }

    /**
     * Base sizes users can pick: height => ladder step (px), lowest first.
     *
     * @return  array<int, array{h: int, fs: int, px: int, px-input: int}>
     */
    public static function control(array $manifest): array
    {
        $scale   = (array) ($manifest['scales']['control'] ?? []);
        $sizes   = isset($scale['steps']) ? array_values((array) ($scale['sizes'] ?? [])) : [];
        $heights = array_column(self::ladder($manifest), null, 'h');
        $out     = [];

        foreach ($sizes ?: array_keys($heights) as $h) {
            if (is_numeric($h) && isset($heights[(int) $h])) {
                $out[(int) $h] = $heights[(int) $h];
            }
        }

        ksort($out);

        return $out ?: $heights;
    }

    /**
     * A saved control size as a base height ("40"): the height itself, an old name (sm / md / lg), the
     * nearest height of an old free size ("44px"), or '' (not set).
     */
    public static function controlStep(array $manifest, $value): string
    {
        $value = trim((string) $value);
        $sizes = self::control($manifest);

        if ($value === '') {
            return '';
        }

        $px = self::LEGACY_SIZES[$value] ?? (preg_match('/^(\d+)\s*(px)?$/i', $value, $m) ? (int) $m[1] : null);

        if ($px === null) {
            return '';
        }

        $nearest = array_key_first($sizes);

        foreach (array_keys($sizes) as $h) {
            if (abs($h - $px) < abs($nearest - $px)) {
                $nearest = $h;
            }
        }

        return (string) $nearest;
    }

    /**
     * The size classes for a base size: xs ... xxl => ladder step (px), kept inside the ladder.
     */
    public static function relative(array $manifest, string $base): array
    {
        $ladder = self::ladder($manifest);
        $sizes  = self::control($manifest);
        $h      = ($sizes[(int) self::controlStep($manifest, $base)] ?? $sizes[(int) self::default($manifest, 'control')])['h'];
        $index  = (int) array_search($h, array_column($ladder, 'h'), true);
        $out    = [];

        foreach (self::RELATIVE as $name => $offset) {
            $out[$name] = $ladder[max(0, min(\count($ladder) - 1, $index + $offset))];
        }

        return $out;
    }

    /**
     * Step used when the style keeps "Template default".
     */
    public static function default(array $manifest, string $scale): string
    {
        $steps = $scale === 'control' ? self::control($manifest) : self::radius($manifest);
        $name  = (string) ($manifest['scales']['defaults'][$scale] ?? self::DEFAULTS[$scale] ?? '');
        $name  = $scale === 'control' ? (string) (self::LEGACY_SIZES[$name] ?? $name) : $name;

        return isset($steps[$name]) ? $name : (string) array_key_first($steps);
    }

    /**
     * A saved value as a step name: the step itself, or the nearest step of an old free size
     * ("8px", ".5rem", "8"), or '' (not set / not readable).
     */
    public static function radiusStep(array $manifest, $value): string
    {
        $value = trim((string) $value);
        $steps = self::radius($manifest);

        if ($value === '' || isset($steps[$value])) {
            return $value;
        }

        if (!preg_match('/^(\d*\.?\d+)\s*(px|rem|em)?$/i', $value, $m)) {
            return '';
        }

        $px      = (float) $m[1] * (\in_array(strtolower($m[2] ?? ''), ['rem', 'em'], true) ? 16 : 1);
        $nearest = '';
        $best    = PHP_FLOAT_MAX;

        foreach ($steps as $name => $size) {
            if ($size < 9999 && abs($size - $px) < $best) {
                [$nearest, $best] = [$name, abs($size - $px)];
            }
        }

        return $nearest;
    }

    /**
     * The step $offset places after (or before) $name, kept inside the scale and away from "pill".
     */
    public static function step(array $manifest, string $name, int $offset): string
    {
        $names = array_keys(array_filter(self::radius($manifest), static fn ($px) => $px < 9999));
        $index = array_search($name, $names, true);

        if ($index === false) {
            return $name;
        }

        return $names[max(0, min(\count($names) - 1, $index + $offset))];
    }

    public static function rem(int $px): string
    {
        return $px === 0 ? '0' : rtrim(rtrim(number_format($px / 16, 4, '.', ''), '0'), '.') . 'rem';
    }
}
