<?php

/**
 * @package     Bee Framework
 * @license     GNU General Public License version 2 or later
 */

namespace Joomla\Plugin\System\Bee\Feature;

use Joomla\Filesystem\File;
use Joomla\Filesystem\Folder;
use Joomla\Registry\Registry;
use Joomla\Plugin\System\Bee\Template\Theme;

\defined('_JEXEC') or die;

/**
 * Settings shared by all the styles of a template (Advanced Settings: Performance, Custom code), kept like the
 * Custom CSS and the Add-ons, in a file of the template:
 *
 *     templates/<template>/custom/settings.json      {"optimize_css": "0", "code_head": "...", ...}
 *
 * The shared settings are the fields of the fieldsets marked global="true" in templateDetails.xml (notes left
 * out). Their values in the file win over the params of the style: Theme::fromTemplate() / fromStyle() put them
 * in the params, so everything reading $theme->params gets them.
 *
 * Saving a style writes the file only when one of these settings was changed (save()): the form carries the
 * fingerprint of the values it opened (param global_hash). So a duplicated style, or a style saved without
 * touching these tabs, never replaces the values another style set. Styles saved before the file existed keep
 * their values in their params: the first one compiled writes the file (migrate()).
 */
final class GlobalSettings
{
    public const FILE = 'settings.json';

    /** @var array<string, array<string, string>> Field name => default, per template */
    private static array $fields = [];

    /**
     * Shared settings of the template: field name => default value.
     *
     * @return  array<string, string>
     */
    public static function fields(string $template): array
    {
        $template = basename($template);

        if (!isset(self::$fields[$template])) {
            $file = JPATH_ROOT . '/templates/' . $template . '/templateDetails.xml';
            $xml  = is_file($file) ? simplexml_load_file($file) : false;
            $out  = [];

            foreach ($xml ? ($xml->xpath('//config/fields[@name="params"]/fieldset[@global="true"]/field') ?: []) : [] as $field) {
                $type = strtolower((string) $field['type']);
                $name = (string) $field['name'];

                if ($name === '' || \in_array($type, ['note', 'spacer'], true) || $name === 'global_hash') {
                    continue;
                }

                $out[$name] = (string) ($field['default'] ?? '');
            }

            self::$fields[$template] = $out;
        }

        return self::$fields[$template];
    }

    public static function relative(string $template): string
    {
        return 'templates/' . $template . '/' . Theme::CUSTOM . '/' . self::FILE;
    }

    public static function file(string $template): string
    {
        return JPATH_ROOT . '/' . self::relative($template);
    }

    /**
     * Values of the file, or null when there is no file yet.
     *
     * @return  array<string, string>|null
     */
    public static function read(string $template): ?array
    {
        $file = self::file($template);

        if (!is_file($file)) {
            return null;
        }

        $data = json_decode((string) file_get_contents($file), true);

        return self::values($template, \is_array($data) ? $data : []);
    }

    /**
     * The shared settings taken from a source (params, file data), every one present: missing => its default.
     *
     * @return  array<string, string>
     */
    public static function values(string $template, Registry|array $source): array
    {
        $source = $source instanceof Registry ? $source->toArray() : $source;
        $out    = [];

        foreach (self::fields($template) as $name => $default) {
            $value      = $source[$name] ?? $default;
            $out[$name] = \is_scalar($value) ? (string) $value : $default;
        }

        return $out;
    }

    /**
     * Puts the values of the file in the params (they win over the params of the style).
     */
    public static function apply(string $template, Registry $params): void
    {
        foreach (self::read($template) ?? [] as $name => $value) {
            $params->set($name, $value);
        }
    }

    /**
     * Fingerprint of a set of values (line ends ignored).
     */
    public static function hash(string $template, Registry|array $source): string
    {
        $values = array_map(static fn ($v) => str_replace("\r\n", "\n", $v), self::values($template, $source));

        return md5((string) json_encode($values));
    }

    /**
     * Fingerprint of what the form shows: the file, else (no file yet) the values of the style.
     */
    public static function opened(string $template, Registry|array $style): string
    {
        $file = self::read($template);

        return self::hash($template, $file ?? $style);
    }

    /**
     * A style was saved: writes its values when they differ from the ones the form opened.
     *
     * @param   Registry  $params  Params of the saved style (as posted by the form)
     * @param   string    $opened  Fingerprint the form opened (param global_hash); '' = not saved from the form
     *
     * @return  array{0: bool, 1: bool}  [file written, file had been changed by another style since the form was opened]
     */
    public static function save(string $template, Registry $params, string $opened): array
    {
        if (!self::fields($template) || $opened === '' || self::hash($template, $params) === $opened) {
            return [false, false];
        }

        $current  = self::read($template);
        $replaced = $current !== null && self::hash($template, $current) !== $opened;
        self::write($template, $params);

        return [true, $replaced];
    }

    public static function write(string $template, Registry|array $source): void
    {
        $file = self::file($template);

        if (!is_dir(\dirname($file))) {
            Folder::create(\dirname($file));
        }

        $json = json_encode(self::values($template, $source), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        if (!File::write($file, $json . "\n")) {
            throw new \RuntimeException('Cannot write ' . self::relative($template));
        }
    }

    /**
     * No file yet: the values of the style compiled first become the shared ones.
     */
    public static function migrate(Theme $theme): void
    {
        if (self::fields($theme->name) && !is_file(self::file($theme->name))) {
            self::write($theme->name, $theme->params);
        }
    }
}
