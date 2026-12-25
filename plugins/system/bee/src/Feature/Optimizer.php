<?php

/**
 * @package     Bee Framework
 * @license     GNU General Public License version 2 or later
 */

namespace Joomla\Plugin\System\Bee\Feature;

use Joomla\CMS\Uri\Uri;
use Joomla\Filesystem\File;
use Joomla\Filesystem\Folder;

\defined('_JEXEC') or die;

/**
 * "Optimize CSS" / "Optimize JS" (Advanced Settings > Performance), as in Bee 1, done the safe way:
 *
 *  - CSS: stylesheets of the site that follow each other in <head> are joined into one cached file
 *    (url() made absolute, files not already .min minified). One request, cached by the browser.
 *  - JS: classic scripts (no type="module", no async) that follow each other are joined into one file;
 *    "defer" scripts into one defer file. Module scripts stay as they are: joining modules can break them.
 *
 * Files whose URL contains one of the "Excluded" strings, external files, files with @import or integrity
 * are left alone. The Renderer turns this on for the page (enable()); the plugin runs it on onAfterRender.
 * Joined files: plugins/system/bee/media/cache/, emptied when a Bee style is saved.
 */
final class Optimizer
{
    public const DIR = \Joomla\Plugin\System\Bee\Bee::MEDIA . '/cache';

    private static ?array $settings = null;

    /**
     * @param  string[]  $cssExcluded
     * @param  string[]  $jsExcluded
     */
    public static function enable(bool $css, array $cssExcluded, bool $js, array $jsExcluded): void
    {
        self::$settings = $css || $js ? ['css' => $css, 'cssEx' => $cssExcluded, 'js' => $js, 'jsEx' => $jsExcluded] : null;
    }

    public static function active(): bool
    {
        return self::$settings !== null;
    }

    /**
     * One "Excluded" setting (one entry per line) => lower case strings.
     */
    public static function list(string $value): array
    {
        return array_values(array_filter(array_map(static fn ($v) => strtolower(trim($v)), preg_split('/[\r\n,]+/', $value))));
    }

    public static function process(string $html): string
    {
        $end = stripos($html, '</head>');

        if (!self::$settings || $end === false) {
            return $html;
        }

        $head = substr($html, 0, $end);

        try {
            if (self::$settings['css']) {
                $head = self::css($head, self::$settings['cssEx']);
            }

            if (self::$settings['js']) {
                $head = self::js($head, self::$settings['jsEx']);
            }
        } catch (\Throwable $e) {
            // Never break a page for an optimization.
            \Joomla\CMS\Log\Log::add('Bee optimize: ' . $e->getMessage(), \Joomla\CMS\Log\Log::WARNING, 'bee');

            return $html;
        }

        return $head . substr($html, $end);
    }

    /**
     * Deletes the joined files (on style save).
     */
    public static function clear(): void
    {
        $dir = JPATH_ROOT . '/' . self::DIR;

        foreach (is_dir($dir) ? (glob($dir . '/*.{css,js}', GLOB_BRACE) ?: []) : [] as $file) {
            @unlink($file);
        }
    }

    /* ------------------------------------------------------------------ */

    private static function css(string $head, array $excluded): string
    {
        preg_match_all('/<link\b[^>]*>/i', $head, $tags, PREG_OFFSET_CAPTURE);

        $candidates = [];

        foreach ($tags[0] as [$tag, $offset]) {
            $attrs = self::attrs($tag);
            $media = strtolower($attrs['media'] ?? 'all');

            if (
                strtolower($attrs['rel'] ?? '') !== 'stylesheet' || isset($attrs['integrity']) || !\in_array($media, ['all', 'screen'], true)
                || !($file = self::local($attrs['href'] ?? '', 'css', $excluded))
            ) {
                continue;
            }

            $candidates[] = ['tag' => $tag, 'offset' => $offset, 'file' => $file, 'group' => $media];
        }

        return self::join($head, $candidates, 'css', static fn (array $group) => '<link href="' . self::url($group, 'css') . '" rel="stylesheet"'
            . ($group[0]['group'] !== 'all' ? ' media="' . $group[0]['group'] . '"' : '') . '>');
    }

    private static function js(string $head, array $excluded): string
    {
        preg_match_all('/<script\b[^>]*\bsrc\s*=[^>]*>\s*<\/script>/i', $head, $tags, PREG_OFFSET_CAPTURE);

        $candidates = [];

        foreach ($tags[0] as [$tag, $offset]) {
            $attrs = self::attrs(substr($tag, 0, strpos($tag, '>') + 1));
            $type  = strtolower($attrs['type'] ?? '');

            if (
                ($type !== '' && $type !== 'text/javascript') || isset($attrs['async']) || isset($attrs['nomodule']) || isset($attrs['integrity'])
                || !($file = self::local($attrs['src'] ?? '', 'js', $excluded))
            ) {
                continue;
            }

            $candidates[] = ['tag' => $tag, 'offset' => $offset, 'file' => $file, 'group' => isset($attrs['defer']) ? 'defer' : 'sync'];
        }

        return self::join($head, $candidates, 'js', static fn (array $group) => '<script src="' . self::url($group, 'js') . '"'
            . ($group[0]['group'] === 'defer' ? ' defer' : '') . '></script>');
    }

    /**
     * Groups of candidates that follow each other (only white space between, same group key); each group
     * of 2 files or more (or 1 file to minify) is replaced by one tag.
     */
    private static function join(string $head, array $candidates, string $type, callable $tag): string
    {
        $groups = [];

        foreach ($candidates as $c) {
            $last = $groups ? $groups[array_key_last($groups)] : null;
            $prev = $last ? $last[array_key_last($last)] : null;

            if (
                $prev && $prev['group'] === $c['group']
                && trim(substr($head, $prev['offset'] + \strlen($prev['tag']), $c['offset'] - $prev['offset'] - \strlen($prev['tag']))) === ''
            ) {
                $groups[array_key_last($groups)][] = $c;
            } else {
                $groups[] = [$c];
            }
        }

        // Replace from the end, so earlier offsets stay right.
        foreach (array_reverse($groups) as $group) {
            if (\count($group) < 2 && ($type === 'js' || str_ends_with($group[0]['file'], '.min.css'))) {
                continue;
            }

            $first = $group[0];
            $last  = $group[array_key_last($group)];
            $start = $first['offset'];
            $stop  = $last['offset'] + \strlen($last['tag']);

            $head = substr($head, 0, $start) . $tag($group) . substr($head, $stop);
        }

        return $head;
    }

    /**
     * URL of the joined file of a group, written when missing. Name: hash of the files and their dates.
     */
    private static function url(array $group, string $type): string
    {
        $key = [];

        foreach ($group as $c) {
            $path  = JPATH_ROOT . '/' . $c['file'];
            $key[] = $c['file'] . '@' . filemtime($path) . '@' . filesize($path);
        }

        $name = substr(md5(implode('|', $key)), 0, 16) . '.' . $type;
        $file = JPATH_ROOT . '/' . self::DIR . '/' . $name;

        if (!is_file($file)) {
            $out = [];

            foreach ($group as $c) {
                $source = (string) file_get_contents(JPATH_ROOT . '/' . $c['file']);
                $out[]  = $type === 'css'
                    ? '/* ' . $c['file'] . " */\n" . self::cssFile($source, $c['file'])
                    : '/* ' . $c['file'] . " */\n" . rtrim($source) . "\n;";
            }

            if (!is_dir(\dirname($file))) {
                Folder::create(\dirname($file));
            }

            // Write then rename: a visitor never gets a half-written file.
            $tmp = $file . '.' . uniqid('', true) . '.tmp';
            File::write($tmp, implode("\n", $out) . "\n");
            @rename($tmp, $file);
        }

        return Uri::root(true) . '/' . self::DIR . '/' . $name;
    }

    /**
     * A stylesheet ready to be joined: @charset dropped, url() pointing to the right place, minified when
     * the file is not already.
     */
    private static function cssFile(string $css, string $path): string
    {
        $css = preg_replace('/^\xEF\xBB\xBF|@charset\s+[^;]+;/i', '', $css);
        $dir = \dirname($path);

        $css = preg_replace_callback('/url\(\s*([\'"]?)([^\'")]+)\1\s*\)/i', static function ($m) use ($dir) {
            $url = trim($m[2]);

            if (preg_match('#^(data:|https?:|//|/|\#)#i', $url)) {
                return $m[0];
            }

            $suffix = '';

            if (preg_match('/^([^?#]*)([?#].*)$/', $url, $parts)) {
                [$url, $suffix] = [$parts[1], $parts[2]];
            }

            $segments = [];

            foreach (explode('/', $dir . '/' . $url) as $segment) {
                if ($segment === '..') {
                    array_pop($segments);
                } elseif ($segment !== '.' && $segment !== '') {
                    $segments[] = $segment;
                }
            }

            return 'url("' . Uri::root(true) . '/' . implode('/', $segments) . $suffix . '")';
        }, $css);

        if (!str_ends_with($path, '.min.css')) {
            $css = preg_replace('#/\*(?!!).*?\*/#s', '', $css);
            $css = preg_replace('/\s+/', ' ', $css);
            $css = preg_replace('/\s*([{};,>])\s*/', '$1', $css);
            $css = str_replace(';}', '}', $css);
        }

        return trim($css);
    }

    /**
     * Site-relative path of a local file of that type (media/..., templates/...), or null: external, excluded, missing,
     * or a stylesheet with @import (it must stay first in its own file).
     */
    private static function local(string $href, string $type, array $excluded): ?string
    {
        $href = html_entity_decode($href, ENT_QUOTES, 'UTF-8');

        if ($href === '' || str_starts_with($href, '//')) {
            return null;
        }

        foreach ($excluded as $string) {
            if (str_contains(strtolower($href), $string)) {
                return null;
            }
        }

        if (preg_match('#^https?://#i', $href)) {
            if (!Uri::isInternal($href)) {
                return null;
            }

            $href = (string) parse_url($href, PHP_URL_PATH);
        }

        $path = (string) parse_url($href, PHP_URL_PATH);
        $base = Uri::root(true) . '/';

        if (!str_starts_with($path, $base) || str_contains($path, '..') || !str_ends_with(strtolower($path), '.' . $type)) {
            return null;
        }

        $path = substr($path, \strlen($base));
        $full = JPATH_ROOT . '/' . $path;

        if (!is_file($full) || str_starts_with($path, self::DIR . '/')) {
            return null;
        }

        if ($type === 'css' && stripos((string) file_get_contents($full), '@import') !== false) {
            return null;
        }

        return $path;
    }

    private static function attrs(string $tag): array
    {
        preg_match_all('/([a-z][a-z0-9_:-]*)(?:\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+)))?/i', preg_replace('/^<\w+|\/?>$/', '', $tag), $m, PREG_SET_ORDER);

        $out = [];

        foreach ($m as $a) {
            $out[strtolower($a[1])] = ($a[2] ?? '') !== '' ? $a[2] : ((($a[3] ?? '') !== '') ? $a[3] : ($a[4] ?? ''));
        }

        return $out;
    }
}
