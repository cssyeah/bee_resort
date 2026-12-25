<?php

/**
 * @package     Bee Framework
 * @license     GNU General Public License version 2 or later
 */

namespace Joomla\Plugin\System\Bee\Feature;

use Joomla\CMS\Http\HttpFactory;
use Joomla\Filesystem\File;
use Joomla\Filesystem\Folder;

\defined('_JEXEC') or die;

/**
 * Google Fonts served by the site (Performance tab > Google Fonts: "From this site"): no request from the
 * visitor's browser to Google (GDPR), one domain less to connect to.
 *
 * When the style is compiled, the Google Fonts stylesheet is fetched once by the server (asking for woff2), its
 * font files are saved next to the compiled CSS and the stylesheet is written with their local URLs:
 *
 *     templates/<template>/css/generated/fonts-<style id>.css
 *     templates/<template>/css/generated/fonts/<hash>.woff2     shared by the styles, kept while in use
 *
 * Any failure (server without internet access, Google down) returns null: the caller keeps the Google URL,
 * so the site never loses its fonts; error() says why (shown in the admin).
 *
 * Font files no stylesheet of the folder uses any more (another font, a style back to Google) are deleted: cleanup().
 */
final class LocalFonts
{
    /**
     * A browser that gets woff2 files (Google picks the format from the user agent).
     */
    private const AGENT = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0 Safari/537.36';

    private static string $error = '';

    /**
     * Why the last css() call returned null ('' after a success).
     */
    public static function error(): string
    {
        return self::$error;
    }

    /**
     * Admin warning when the fonts of a style could not be served by the site (compiled data "fonts_error"),
     * once per page: a save shows it, the edit page it redirects to does not add it again.
     */
    public static function notice(?array $compiled): void
    {
        $error = (string) ($compiled['fonts_error'] ?? '');
        $app   = \Joomla\CMS\Factory::getApplication();

        if ($error === '' || !$app->isClient('administrator')) {
            return;
        }

        $app->getLanguage()->load('plg_system_bee', JPATH_PLUGINS . '/system/bee');
        $text = \Joomla\CMS\Language\Text::sprintf('PLG_SYSTEM_BEE_FONTS_ERROR', htmlspecialchars($error, ENT_QUOTES, 'UTF-8'));

        foreach ($app->getMessageQueue() as $message) {
            if (($message['message'] ?? '') === $text) {
                return;
            }
        }

        $app->enqueueMessage($text, 'warning');
    }

    /**
     * Site-relative path of the local stylesheet, or null (keep the Google URL).
     *
     * @param  string  $url   Google Fonts css2 URL (Css\Generator::fontsUrl())
     * @param  string  $dir   Absolute folder of the compiled files (css/generated)
     * @param  string  $web   Site-relative path of that folder
     * @param  string  $name  File name of the stylesheet (fonts-<style id>.css)
     */
    public static function css(string $url, string $dir, string $web, string $name): ?string
    {
        self::$error = '';

        if (!str_starts_with($url, 'https://fonts.googleapis.com/')) {
            self::$error = 'not a Google Fonts URL';

            return null;
        }

        try {
            $http     = HttpFactory::getHttp();
            $response = $http->get($url, ['User-Agent' => self::AGENT], 10);

            if ($response->getStatusCode() !== 200) {
                self::$error = 'fonts.googleapis.com answered HTTP ' . $response->getStatusCode();

                return null;
            }

            $css = (string) $response->getBody();

            if (!str_contains($css, '@font-face')) {
                self::$error = 'fonts.googleapis.com sent no font';

                return null;
            }

            if (!is_dir($dir . '/fonts') && !Folder::create($dir . '/fonts')) {
                self::$error = 'cannot create ' . $web . '/fonts';

                return null;
            }

            $failed = false;
            $css    = preg_replace_callback('#url\((https://fonts\.gstatic\.com/[^)\s]+)\)#', static function (array $m) use ($http, $dir, $web, &$failed): string {
                $ext  = strtolower(pathinfo(parse_url($m[1], PHP_URL_PATH) ?: '', PATHINFO_EXTENSION));
                $ext  = \in_array($ext, ['woff2', 'woff', 'ttf'], true) ? $ext : 'woff2';
                $file = substr(md5($m[1]), 0, 16) . '.' . $ext;

                if (!is_file($dir . '/fonts/' . $file)) {
                    $font = $http->get($m[1], ['User-Agent' => self::AGENT], 10);

                    if ($font->getStatusCode() !== 200) {
                        $failed      = true;
                        self::$error = 'fonts.gstatic.com answered HTTP ' . $font->getStatusCode();

                        return $m[0];
                    }

                    if (!File::write($dir . '/fonts/' . $file, (string) $font->getBody())) {
                        $failed      = true;
                        self::$error = 'cannot write ' . $web . '/fonts/' . $file;

                        return $m[0];
                    }
                }

                // Relative to the stylesheet, which sits in the same folder as fonts/.
                return 'url(fonts/' . $file . ')';
            }, $css);

            if ($failed || $css === null) {
                self::$error = self::$error ?: 'download failed';

                return null;
            }

            if (!File::write($dir . '/' . $name, "/* Google Fonts served by the site (Bee) */\n" . $css)) {
                self::$error = 'cannot write ' . $web . '/' . $name;

                return null;
            }

            return $web . '/' . $name;
        } catch (\Throwable $e) {
            self::$error = $e->getMessage() ?: \get_class($e);

            return null;
        }
    }

    /**
     * Deletes the font files of css/generated/fonts/ that no fonts-<style>.css of the folder uses (a font changed,
     * a style back to Google), then the folder itself when it is empty.
     */
    public static function cleanup(string $dir): void
    {
        if (!is_dir($dir . '/fonts')) {
            return;
        }

        $used = [];

        foreach (glob($dir . '/fonts-*.css') ?: [] as $css) {
            if (preg_match_all('#url\(fonts/([a-z0-9]+\.(?:woff2|woff|ttf))\)#', (string) file_get_contents($css), $m)) {
                $used += array_flip($m[1]);
            }
        }

        foreach (glob($dir . '/fonts/*') ?: [] as $file) {
            if (is_file($file) && !isset($used[basename($file)])) {
                @unlink($file);
            }
        }

        if (!(glob($dir . '/fonts/*') ?: [])) {
            @rmdir($dir . '/fonts');
        }
    }
}
