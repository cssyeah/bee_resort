<?php

/**
 * @package     Bee Framework
 * @license     GNU General Public License version 2 or later
 */

namespace Joomla\Plugin\System\Bee\Template;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Session\Session;
use Joomla\Database\ParameterType;
use Joomla\Plugin\System\Bee\Css\Compiler;
use Joomla\Plugin\System\Bee\Feature\Addons;
use Joomla\Plugin\System\Bee\Feature\CustomCss;
use Joomla\Plugin\System\Bee\Feature\GlobalSettings;
use Joomla\Plugin\System\Bee\Feature\Optimizer;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/**
 * Settings of a template style as a file (Overview): export, import, reset to the template defaults.
 *
 *     {"bee": 2, "template": "bee_starter", "style": "Bee Starter - Default", "exported": "2026-12-07T10:00:00+00:00",
 *      "params": {...}, "custom_css": "..."}
 *
 * Import keeps only the settings the template declares (templateDetails.xml), for a style of the same template.
 * Add-ons, like the Custom CSS, are a file shared by the styles (custom/add-ons.json): exported as "addons",
 * imported when the file has some, never touched by a reset. So are the Performance and Custom code settings
 * (custom/settings.json): exported in the params, imported into the shared file, never touched by a reset.
 * Import and reset write the style row, compile its CSS again and clear the joined CSS / JS (as a save does);
 * the page is reloaded afterwards. Custom CSS is a file shared by the styles of the template: imported when the
 * file has some, never touched by a reset.
 *
 * Same rules as the style form: administrator, CSRF token, "core.edit" on com_templates.
 * administrator/index.php?option=com_ajax&group=system&plugin=bee&format=json&action=export|import|reset&style=<id>
 */
final class StyleSettings
{
    public const ACTIONS = ['export', 'import', 'reset'];

    public static function handle(string $action): array
    {
        $app  = Factory::getApplication();
        $user = $app->getIdentity();

        $app->getLanguage()->load('plg_system_bee', JPATH_PLUGINS . '/system/bee');

        if (!$app->isClient('administrator') || !$user || $user->guest) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        if (!Session::checkToken('get') && !Session::checkToken()) {
            throw new \RuntimeException(Text::_('JINVALID_TOKEN'), 403);
        }

        if (!$user->authorise('core.edit', 'com_templates')) {
            throw new \RuntimeException(Text::_('JLIB_APPLICATION_ERROR_EDIT_NOT_PERMITTED'), 403);
        }

        $style = self::style($app->getInput()->getInt('style', 0));

        return match ($action) {
            'export' => self::export($style),
            'import' => self::import($style, (string) $app->getInput()->post->getRaw('data', '')),
            'reset'  => self::write($style, new Registry()),
            default  => throw new \RuntimeException('Unknown action', 400),
        };
    }

    /**
     * The style row: a site style of a Bee template.
     */
    private static function style(int $id): object
    {
        $db    = Factory::getContainer()->get('DatabaseDriver');
        $query = $db->getQuery(true)
            ->select($db->quoteName(['id', 'template', 'title', 'params', 'client_id']))
            ->from($db->quoteName('#__template_styles'))
            ->where($db->quoteName('id') . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER);

        $style = $db->setQuery($query)->loadObject();

        if (!$style || (int) $style->client_id !== 0 || !Theme::isBee((string) $style->template)) {
            throw new \RuntimeException(Text::_('PLG_SYSTEM_BEE_STYLE_NOT_FOUND'), 404);
        }

        return $style;
    }

    private static function export(object $style): array
    {
        // Add-ons of the style: the shared file, else (no file yet) its old param.
        $theme  = Theme::fromStyle((string) $style->template, (int) $style->id, new Registry($style->params));
        // Params as the style uses them: the shared Performance / Custom code values included.
        $params = new Registry($theme->params->toArray());
        $params->set('global_hash', '');
        $params->set('custom_css', '');
        $params->set('custom_css_hash', '');
        $params->set('addons', '');
        $params->set('addons_hash', '');

        return [
            'file' => trim(preg_replace('/[^a-z0-9_]+/', '-', strtolower($style->template . '-' . $style->title)), '-') . '.json',
            'data' => [
                'bee'        => 2,
                'template'   => (string) $style->template,
                'style'      => (string) $style->title,
                'exported'   => gmdate('c'),
                'params'     => $params->toArray(),
                'custom_css' => (string) CustomCss::read((string) $style->template),
                'addons'     => json_decode(Addons::value($theme), true),
            ],
        ];
    }

    private static function import(object $style, string $json): array
    {
        $data = json_decode($json, true);

        if (!\is_array($data) || (int) ($data['bee'] ?? 0) !== 2 || !\is_array($data['params'] ?? null)) {
            throw new \RuntimeException(Text::_('PLG_SYSTEM_BEE_IMPORT_INVALID'), 400);
        }

        if ((string) ($data['template'] ?? '') !== (string) $style->template) {
            throw new \RuntimeException(Text::sprintf('PLG_SYSTEM_BEE_IMPORT_OTHER_TEMPLATE', (string) ($data['template'] ?? '?'), $style->template), 400);
        }

        $known  = self::fields((string) $style->template);
        $params = new Registry();

        foreach ($data['params'] as $name => $value) {
            if (\in_array((string) $name, $known, true) && !\in_array($name, ['custom_css', 'custom_css_hash', 'addons', 'addons_hash', 'global_hash'], true) && (\is_scalar($value) || \is_array($value))) {
                $params->set((string) $name, $value);
            }
        }

        if (trim((string) ($data['custom_css'] ?? '')) !== '') {
            CustomCss::write((string) $style->template, (string) $data['custom_css']);
        }

        // Performance, Custom code: shared by the styles. The imported values replace the shared ones.
        $shared = array_intersect_key($params->toArray(), GlobalSettings::fields((string) $style->template));

        if ($shared) {
            GlobalSettings::write((string) $style->template, array_merge(GlobalSettings::read((string) $style->template) ?? [], $shared));
        }

        // Add-ons: shared by the styles. A file of the format before (list in params) still brings its list.
        $addons = $data['addons'] ?? ($data['params']['addons'] ?? null);

        if ($addons !== null && Addons::rows($addons)) {
            Addons::write((string) $style->template, $addons);
        }

        return self::write($style, $params);
    }

    /**
     * Names of the settings the template declares (fields of its params).
     *
     * @return  string[]
     */
    private static function fields(string $template): array
    {
        $xml = simplexml_load_file(JPATH_ROOT . '/templates/' . basename($template) . '/templateDetails.xml');

        if (!$xml) {
            return [];
        }

        // Field names, plus the old names a field still reads (legacy="btn_shape").
        $names = [
            ...($xml->xpath('//config/fields[@name="params"]/fieldset/field/@name') ?: []),
            ...($xml->xpath('//config/fields[@name="params"]/fieldset/field/@legacy') ?: []),
        ];

        return array_values(array_unique(array_map('strval', $names)));
    }

    private static function write(object $style, Registry $params): array
    {
        $db     = Factory::getContainer()->get('DatabaseDriver');
        $id     = (int) $style->id;
        $string = $params->toString();
        $query  = $db->getQuery(true)
            ->update($db->quoteName('#__template_styles'))
            ->set($db->quoteName('params') . ' = :params')
            ->where($db->quoteName('id') . ' = :id')
            ->bind(':params', $string)
            ->bind(':id', $id, ParameterType::INTEGER);

        $db->setQuery($query)->execute();

        Optimizer::clear();
        Compiler::compile(Theme::fromStyle((string) $style->template, $id, $params));

        return ['done' => true];
    }
}
