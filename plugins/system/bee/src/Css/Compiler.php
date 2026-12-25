<?php

/**
 * @package     Bee Framework
 * @license     GNU General Public License version 2 or later
 */

namespace Joomla\Plugin\System\Bee\Css;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use Joomla\Filesystem\File;
use Joomla\Filesystem\Folder;
use Joomla\Plugin\System\Bee\Feature\Addons;
use Joomla\Plugin\System\Bee\Feature\CustomCss;
use Joomla\Plugin\System\Bee\Feature\GlobalSettings;
use Joomla\Plugin\System\Bee\Feature\LocalFonts;
use Joomla\Plugin\System\Bee\Feature\MegaMenu;
use Joomla\Plugin\System\Bee\Template\Theme;

\defined('_JEXEC') or die;

/**
 * Writes, per template style:
 *  - templates/<tpl>/css/generated/style-<id>.css  (CSS variables + custom CSS, cached by browsers)
 *  - templates/<tpl>/css/generated/style-<id>.php  (pre-computed data, kept in memory by OPcache)
 *
 * A frontend request only includes the PHP file: no JSON/XML parsing, no database query.
 */
final class Compiler
{
    /**
     * Bump when the format of the compiled data changes.
     */
    public const SCHEMA = 29;

    public static function dir(Theme $theme): string
    {
        return JPATH_ROOT . '/templates/' . $theme->name . '/css/generated';
    }

    /**
     * Compiled data of a style, compiled again when the params or bee.json changed.
     */
    public static function get(Theme $theme): array
    {
        $file = self::dir($theme) . '/style-' . $theme->styleId . '.php';
        $data = is_file($file) ? include $file : null;

        if (\is_array($data) && ($data['schema'] ?? 0) === self::SCHEMA && ($data['fingerprint'] ?? '') === $theme->fingerprint()) {
            return $data;
        }

        return self::compile($theme);
    }

    /**
     * Drops the compiled data of every style of the template: each one compiles again on its next page.
     */
    public static function invalidate(Theme $theme): void
    {
        foreach (glob(self::dir($theme) . '/style-*.php') ?: [] as $file) {
            @unlink($file);

            if (\function_exists('opcache_invalidate')) {
                @opcache_invalidate($file, true);
            }
        }
    }

    public static function compile(Theme $theme): array
    {
        // Older styles: their Custom CSS param becomes custom/css/custom.css.
        CustomCss::migrate($theme);

        // Older styles: their Add-ons param becomes custom/add-ons.json.
        Addons::migrate($theme);

        // Older styles: their Performance / Custom code values become custom/settings.json.
        GlobalSettings::migrate($theme);

        $manifest  = $theme->manifest();
        $generator = new Generator($manifest, $theme->params);
        $css       = $generator->css();
        $dir       = self::dir($theme);
        $base      = 'style-' . $theme->styleId;

        [$fonts, $fontsError] = self::fonts($theme, $generator->fontsUrl());

        $data = [
            'schema'      => self::SCHEMA,
            'fingerprint' => $theme->fingerprint(),
            'hash'        => substr(md5($css), 0, 10),
            'css'         => 'templates/' . $theme->name . '/css/generated/' . $base . '.css',
            'fonts'       => $fonts,
            // Why Google Fonts could not be served by the site ('' when fine): shown in the admin.
            'fonts_error' => $fontsError,
            'sections'    => self::sections($manifest),
            'layouts'     => self::layouts($manifest),
            // Mega menus (Navigation tab), checked: [moduleId => [itemId => config]]; null = never saved.
            'mega'        => MegaMenu::normalize($theme->params->get('megamenu')),
        ];

        if (!is_dir($dir)) {
            Folder::create($dir);
        }

        $php = "<?php\n\\defined('_JEXEC') or die;\n\nreturn " . var_export($data, true) . ";\n";

        if (!File::write($dir . '/' . $base . '.css', $css) || !File::write($dir . '/' . $base . '.php', $php)) {
            throw new \RuntimeException('Cannot write ' . $dir);
        }

        if (\function_exists('opcache_invalidate')) {
            @opcache_invalidate($dir . '/' . $base . '.php', true);
        }

        return $data;
    }

    /**
     * Google Fonts stylesheet: the Google URL, or a copy served by the site (Performance tab, Feature\LocalFonts).
     * A failed download keeps the Google URL and gives the reason (compiled data "fonts_error", shown in the
     * admin). Downloaded files no style uses any more are deleted.
     *
     * @return  array{0: string, 1: string}  [stylesheet, error]
     */
    private static function fonts(Theme $theme, string $url): array
    {
        $dir   = self::dir($theme);
        $local = 'fonts-' . $theme->styleId . '.css';
        $error = '';

        if ($url === '' || $theme->params->get('fonts_source', 'google') !== 'local') {
            if (is_file($dir . '/' . $local)) {
                @unlink($dir . '/' . $local);
            }
        } else {
            if (!is_dir($dir)) {
                Folder::create($dir);
            }

            $copy  = LocalFonts::css($url, $dir, 'templates/' . $theme->name . '/css/generated', $local);
            $error = $copy === null ? LocalFonts::error() : '';
            $url   = $copy ?? $url;

            // A failed download must not leave an old copy (other fonts) behind.
            if ($copy === null && is_file($dir . '/' . $local)) {
                @unlink($dir . '/' . $local);
            }
        }

        self::prune($theme->name);

        return [$url, $error];
    }

    /**
     * Deletes the compiled files of the template's styles that no longer exist (style-<id>.css / .php,
     * fonts-<id>.css), then the downloaded font files nothing uses any more. Run when a style is deleted and
     * at every compile.
     */
    public static function prune(string $template): void
    {
        $template = basename($template);
        $dir      = JPATH_ROOT . '/templates/' . $template . '/css/generated';

        if (!is_dir($dir)) {
            return;
        }

        $db    = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->select($db->quoteName('id'))
            ->from($db->quoteName('#__template_styles'))
            ->where($db->quoteName('template') . ' = :template')
            ->where($db->quoteName('client_id') . ' = 0')
            ->bind(':template', $template);

        try {
            $ids = array_flip(array_map('intval', $db->setQuery($query)->loadColumn() ?: []));
        } catch (\Throwable $e) {
            return;
        }

        foreach (glob($dir . '/{style,fonts}-*.{css,php}', GLOB_BRACE) ?: [] as $file) {
            if (preg_match('/^(?:style|fonts)-(\d+)\.(?:css|php)$/', basename($file), $m) && !isset($ids[(int) $m[1]])) {
                @unlink($file);

                if (\function_exists('opcache_invalidate') && str_ends_with($file, '.php')) {
                    @opcache_invalidate($file, true);
                }
            }
        }

        LocalFonts::cleanup($dir);
    }

    /**
     * Compiled data of a style as it is on disk (no compile), or null.
     */
    public static function read(string $template, int $styleId): ?array
    {
        $file = JPATH_ROOT . '/templates/' . basename($template) . '/css/generated/style-' . $styleId . '.php';
        $data = is_file($file) ? include $file : null;

        return \is_array($data) ? $data : null;
    }

    private static function sections(array $manifest): array
    {
        $sections = [];

        foreach ((array) ($manifest['sections'] ?? []) as $id => $section) {
            if (!Sanitize::ident($id) || !\is_array($section)) {
                continue;
            }

            $sections[$id] = [
                'file'      => Sanitize::ident($section['file'] ?? $id) ?: $id,
                'positions' => array_values(array_filter((array) ($section['positions'] ?? []), [Sanitize::class, 'ident'])),
                'container' => (string) ($section['container'] ?? 'container'),
                'spacing'   => (string) ($section['spacing'] ?? ''),
                'always'    => !empty($section['always']),
                'tag'       => \in_array($section['tag'] ?? '', ['header', 'footer', 'main', 'aside', 'div'], true) ? $section['tag'] : 'section',
            ];
        }

        return $sections;
    }

    private static function layouts(array $manifest): array
    {
        $layouts = [];

        foreach ((array) ($manifest['layouts'] ?? []) as $name => $layout) {
            if (Sanitize::ident($name) && \is_array($layout)) {
                $layouts[$name] = array_values(array_filter((array) ($layout['sections'] ?? []), [Sanitize::class, 'ident']));
            }
        }

        return $layouts;
    }
}
