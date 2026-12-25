<?php

/**
 * @package     Bee Framework
 * @license     GNU General Public License version 2 or later
 */

namespace Joomla\Plugin\System\Bee\Feature;

use Joomla\CMS\WebAsset\WebAssetManager;
use Joomla\Filesystem\File;
use Joomla\Filesystem\Folder;
use Joomla\Plugin\System\Bee\Template\Theme;

\defined('_JEXEC') or die;

/**
 * Add-ons (Advanced Settings > Add-ons): libraries the site loads on every page, a JS library, a font, an
 * icon set... A list [{name, css, js, enabled, jquery}] (css / js: one path per line), kept like the Custom CSS:
 *
 *     templates/<template>/custom/add-ons.json
 *
 * One file per template, shared by all its styles (every style loads it, the Add-ons tab of every style shows it).
 * Saving a style writes the file only when the list was changed (save()): the form carries the fingerprint of the
 * list it opened (param addons_hash). Styles saved before keep their list in the "addons" param: it is read while
 * there is no file, and moved to the file the first time (migrate()).
 *
 * A path is looked for in the add-ons/ folder of the template, the first one found wins:
 *
 *     templates/<template>/custom/add-ons/   (yours, kept by template updates)
 *     templates/<template>/add-ons/          (shipped with the template)
 *     then the same two folders of the parent template
 *
 *     swiper/swiper-bundle.min.css   =>  templates/bee_starter/add-ons/swiper/swiper-bundle.min.css
 *
 * A full URL (https://..., //...) is loaded as it is. CSS is loaded before the template CSS (the template can
 * style over it), JS with "defer" (.mjs as a module).
 */
final class Addons
{
    public const DIR = 'add-ons';

    public const FILE = 'add-ons.json';

    /**
     * Site-relative path of the shared list (templates/<template>/custom/add-ons.json).
     */
    public static function relative(string $template): string
    {
        return 'templates/' . $template . '/' . Theme::CUSTOM . '/' . self::FILE;
    }

    public static function file(string $template): string
    {
        return JPATH_ROOT . '/' . self::relative($template);
    }

    /**
     * The list of the template as JSON, or null when there is no file yet.
     */
    public static function read(string $template): ?string
    {
        $file = self::file($template);

        return is_file($file) ? json_encode(self::rows((string) file_get_contents($file))) : null;
    }

    /**
     * The list in use: the shared file, else (older styles, no file yet) the "addons" param of the style.
     */
    public static function value(Theme $theme): string
    {
        return self::read($theme->name) ?? json_encode(self::rows($theme->params->get('addons', '')));
    }

    /**
     * Fingerprint of a list, whatever its form ('' / '[]' / null => the empty list).
     */
    public static function hash(mixed $value): string
    {
        return md5((string) json_encode(self::rows($value ?? '')));
    }

    /**
     * Fingerprint of the file now (no file => the empty list).
     */
    public static function current(string $template): string
    {
        return self::hash(self::read($template));
    }

    /**
     * A style was saved: writes the list of the form when it differs from the one the form opened.
     *
     * @param   mixed   $value   List of the form (param addons)
     * @param   string  $opened  Fingerprint the form opened (param addons_hash); '' = not saved from the form
     *                           (duplicate, API...): the file is left alone.
     *
     * @return  bool  True when the file was changed by another style since the form was opened, and replaced.
     */
    public static function save(string $template, mixed $value, string $opened): bool
    {
        if ($opened === '' || self::hash($value) === $opened) {
            return false;
        }

        $replaced = self::current($template) !== $opened;
        self::write($template, $value);

        return $replaced;
    }

    /**
     * Writes the list (an empty list is kept as [] so the styles do not fall back to their old param).
     */
    public static function write(string $template, mixed $value): void
    {
        $file = self::file($template);

        if (!is_dir(\dirname($file))) {
            Folder::create(\dirname($file));
        }

        $json = json_encode(self::rows($value), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        if (!File::write($file, $json . "\n")) {
            throw new \RuntimeException('Cannot write ' . self::relative($template));
        }
    }

    /**
     * Older styles keep their list in the "addons" param: moved to the file once (when the style is compiled),
     * as long as there is no file yet and the list is not empty.
     */
    public static function migrate(Theme $theme): void
    {
        $rows = self::rows($theme->params->get('addons', ''));

        if ($rows && !is_file(self::file($theme->name))) {
            self::write($theme->name, $rows);
        }
    }

    /**
     * Enabled rows: [{name, css: string[], js: string[]}].
     */
    public static function items(Theme $theme): array
    {
        $out = [];

        foreach (self::rows(self::value($theme)) as $row) {
            if (!$row['enabled']) {
                continue;
            }

            $css = self::paths((string) ($row['css'] ?? ''));
            $js  = self::paths((string) ($row['js'] ?? ''));

            if ($css || $js) {
                $out[] = ['name' => trim((string) ($row['name'] ?? '')), 'css' => $css, 'js' => $js, 'jquery' => $row['jquery']];
            }
        }

        return $out;
    }

    /**
     * Rows of the param, whatever its form: JSON string (BeeAddons field), array / object (first beta, a subform).
     *
     * @return  array<array{name: string, css: string, js: string, enabled: bool, jquery: bool}>
     */
    public static function rows(mixed $value): array
    {
        if (\is_string($value)) {
            $value = trim($value) === '' ? [] : json_decode($value, true);
        }

        $out = [];

        foreach (\is_array($value) || \is_object($value) ? (array) $value : [] as $row) {
            if (!\is_array($row) && !\is_object($row)) {
                continue;
            }

            $row   = (array) $row;
            $out[] = [
                'name'    => trim((string) ($row['name'] ?? '')),
                'css'     => trim((string) ($row['css'] ?? '')),
                'js'      => trim((string) ($row['js'] ?? '')),
                'enabled' => !\in_array($row['enabled'] ?? true, [false, 0, '0', 'false'], true),
                'jquery'  => \in_array($row['jquery'] ?? false, [true, 1, '1', 'true'], true),
            ];
        }

        return $out;
    }

    /**
     * Registers and uses the files of the enabled add-ons. Missing local files are skipped.
     */
    public static function load(Theme $theme, WebAssetManager $wa): void
    {
        foreach (self::items($theme) as $i => $item) {
            $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($item['name'])), '-') ?: 'addon';

            foreach (['css', 'js'] as $type) {
                foreach ($item[$type] as $j => $path) {
                    if (!$file = self::resolve($theme, $path, $type)) {
                        continue;
                    }

                    $name    = 'bee.addon.' . $slug . '.' . ($i + 1) . '.' . ($j + 1);
                    $options = ['version' => $file['version']];

                    if ($type === 'css') {
                        $wa->registerAndUseStyle($name, $file['uri'], $options);
                    } else {
                        $module = str_ends_with(strtolower((string) parse_url($path, PHP_URL_PATH)), '.mjs');
                        // "Needs jQuery": Joomla's jQuery first (one copy for the whole page, as extensions load it).
                        $deps = $item['jquery'] ? ['jquery'] : [];
                        $wa->registerAndUseScript($name, $file['uri'], $options, $module ? ['type' => 'module'] : ['defer' => true], $deps);
                    }
                }
            }
        }
    }

    /**
     * URI for the asset manager (site-relative path or full URL) and version, or null when not usable.
     */
    public static function resolve(Theme $theme, string $path, string $type): ?array
    {
        if (preg_match('#^(https?:)?//#i', $path)) {
            return ['uri' => $path, 'version' => false];
        }

        $path = ltrim(str_replace('\\', '/', $path), '/');
        $ext  = strtolower(pathinfo((string) parse_url($path, PHP_URL_PATH), PATHINFO_EXTENSION));

        if ($path === '' || str_contains($path, '..') || !\in_array($ext, $type === 'css' ? ['css'] : ['js', 'mjs'], true)) {
            return null;
        }

        $path = (string) parse_url($path, PHP_URL_PATH);
        $file = $theme->find(self::DIR . '/' . $path);

        if (!$file) {
            return null;
        }

        return [
            'uri'     => substr($file, \strlen(JPATH_ROOT) + 1),
            'version' => (string) filemtime($file),
        ];
    }

    /**
     * Files of that type in the add-ons folders, as paths to type in a row (suggestions of the admin field).
     */
    public static function files(Theme $theme, string $type): array
    {
        $exts = $type === 'css' ? ['css'] : ['js', 'mjs'];
        $out  = [];

        foreach ($theme->dirs() as $dir) {
            $root = $dir . '/' . self::DIR;

            if (!is_dir($root)) {
                continue;
            }

            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
            $it->setMaxDepth(4);

            foreach ($it as $file) {
                if ($file->isFile() && \in_array(strtolower($file->getExtension()), $exts, true)) {
                    $out[] = str_replace('\\', '/', substr($file->getPathname(), \strlen($root) + 1));
                }
            }
        }

        $out = array_values(array_unique($out));
        sort($out);

        return $out;
    }

    /**
     * One path per line => ['a.css', 'b.css'] (a URL may hold commas: lines only).
     */
    private static function paths(string $value): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/[\r\n]+/', $value))));
    }
}
