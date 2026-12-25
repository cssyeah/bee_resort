<?php

/**
 * @package     Bee Framework
 * @license     GNU General Public License version 2 or later
 */

namespace Joomla\Plugin\System\Bee\Feature;

use Joomla\Filesystem\File;
use Joomla\Filesystem\Folder;
use Joomla\Plugin\System\Bee\Template\Theme;

\defined('_JEXEC') or die;

/**
 * Custom CSS (Advanced Settings > Customize style), kept as a file like the custom layouts:
 *
 *     templates/<template>/custom/css/custom.css
 *
 * One file per template, shared by all its styles: every style loads it, the editor of every style shows it.
 * The file is loaded after the template CSS and the style CSS. custom/ is not listed in templateDetails.xml:
 * template updates leave it alone.
 *
 * Saving a style writes the file only when the editor was changed (save()): the form carries the fingerprint of
 * the file it opened (param custom_css_hash). So a duplicated style, a style saved without touching the editor,
 * or a form opened before another style changed the file never replace (or delete) the shared CSS.
 */
final class CustomCss
{
    public const PATH = 'css/custom.css';

    /**
     * Site-relative path of the file (templates/<template>/custom/css/custom.css).
     */
    public static function relative(string $template): string
    {
        return 'templates/' . $template . '/' . Theme::CUSTOM . '/' . self::PATH;
    }

    public static function file(string $template): string
    {
        return JPATH_ROOT . '/' . self::relative($template);
    }

    public static function read(string $template): ?string
    {
        $file = self::file($template);

        return is_file($file) ? (string) file_get_contents($file) : null;
    }

    /**
     * Fingerprint of a CSS text, as written in the file (line ends, outer spaces ignored).
     */
    public static function hash(?string $css): string
    {
        return md5(trim(str_replace("\r\n", "\n", (string) $css)));
    }

    /**
     * Fingerprint of the file now ('' file => hash of '').
     */
    public static function current(string $template): string
    {
        return self::hash(self::read($template));
    }

    /**
     * A style was saved: writes the editor content when it differs from what the form opened.
     *
     * @param   string  $css     Editor content (param custom_css)
     * @param   string  $opened  Fingerprint the form opened (param custom_css_hash); '' = not saved from the
     *                           editor (duplicate, API...): the file is left alone.
     *
     * @return  bool  True when the file was changed by another style since the form was opened, and replaced.
     */
    public static function save(string $template, string $css, string $opened): bool
    {
        if ($opened === '' || self::hash($css) === $opened) {
            return false;
        }

        $replaced = self::current($template) !== $opened;
        self::write($template, $css);

        return $replaced;
    }

    /**
     * Writes the file, or deletes it when the CSS is empty.
     */
    public static function write(string $template, string $css): void
    {
        $file = self::file($template);
        $css  = str_replace("\r\n", "\n", trim($css));

        if ($css === '') {
            if (is_file($file) && !@unlink($file)) {
                throw new \RuntimeException('Cannot delete ' . self::relative($template));
            }

            return;
        }

        if (!is_dir(\dirname($file))) {
            Folder::create(\dirname($file));
        }

        if (!File::write($file, $css . "\n")) {
            throw new \RuntimeException('Cannot write ' . self::relative($template));
        }
    }

    /**
     * Styles saved before the file existed keep their CSS in the "custom_css" param: moved to the file
     * once (when the style is compiled), as long as there is no file yet.
     */
    public static function migrate(Theme $theme): void
    {
        $css = trim((string) $theme->params->get('custom_css', ''));

        if ($css !== '' && !is_file(self::file($theme->name))) {
            self::write($theme->name, $css);
        }
    }
}
