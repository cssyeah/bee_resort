<?php

/**
 * @package     Bee Framework
 * @license     GNU General Public License version 2 or later
 */

namespace Joomla\Plugin\System\Bee\Field;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\FormField;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;

\defined('_JEXEC') or die;

/**
 * Invisible field: loads the Bee admin UI on the template style form.
 *
 *     <field name="bee_admin" type="BeeAdmin" />
 *
 * Also hands the admin script the sidebar groups (fieldset attribute group="...")
 * and the Overview card that replaces the content of Joomla's "Details" tab.
 */
class BeeAdminField extends FormField
{
    protected $type = 'BeeAdmin';

    /**
     * Sidebar order. Fieldsets without a group get their own item, before "Menu Assignment"; "Backup" (added by the
     * plugin, Field\BeeBackupField) comes last.
     */
    private const GROUPS = ['overview', 'site', 'navigation', 'layouts', 'advanced', 'assignment', 'backup'];

    private const LAST = ['assignment', 'backup'];

    public function renderField($options = [])
    {
        AdminContext::loadAssets($this->form);

        Factory::getApplication()->getDocument()->addScriptOptions('bee.shell', [
            'groups' => $this->groups(),
            // Tooltip of the tabs shared by all the styles (fieldset attribute global="true" / "file")
            'global' => ['title' => Text::_('PLG_SYSTEM_BEE_GLOBAL_DESC')],
        ]);

        return '<div class="bee-admin-root" hidden></div><template id="bee-overview">' . $this->overview() . '</template>';
    }

    protected function getInput()
    {
        return '';
    }

    /**
     * field name => default value of a fieldset, read from the form XML (no field is built): the accordion
     * of a long tab marks the sections whose values differ from these ("Customized").
     *
     * @return  array<string, string>
     */
    private function defaults(string $fieldset): array
    {
        $out = [];

        foreach ($this->form->getXml()->xpath('//fieldset[@name="' . $fieldset . '"]//field[@name]') ?: [] as $field) {
            $type = strtolower((string) $field['type']);

            if (\in_array($type, ['note', 'spacer', 'beeadmin'], true)) {
                continue;
            }

            $out[(string) $field['name']] = (string) $field['default'];
        }

        return $out;
    }

    /**
     * [{id, label, tabs: [{id, label, icon, accordion, defaults}]}] in sidebar order.
     *
     * accordion (fieldset attribute): "false" never folds the tab's sections, "true" folds them even when there are
     * only two; by default a tab with three sections or more (note fields with class bee-heading) is folded.
     */
    private function groups(): array
    {
        $groups = [];

        foreach (self::GROUPS as $id) {
            $groups[$id] = ['id' => $id, 'label' => Text::_('PLG_SYSTEM_BEE_GROUP_' . strtoupper($id)), 'tabs' => []];
        }

        $groups['overview']['tabs'][]   = ['id' => 'details', 'label' => $groups['overview']['label']];
        $groups['assignment']['tabs'][] = ['id' => 'assignment', 'label' => $groups['assignment']['label']];

        foreach ($this->form->getFieldsets('params') as $name => $fieldset) {
            $label = Text::_((string) ($fieldset->label ?? $name));
            $group = (string) ($fieldset->group ?? '') ?: $name;

            if (!isset($groups[$group])) {
                $groups[$group] = ['id' => $group, 'label' => $label, 'tabs' => []];
            }

            // Optional icons, a file name of media/images/icons without .svg (see icon()):
            //   icon="image"         => icon of this fieldset's sub tab
            //   groupicon="palette"  => icon of its group in the sidebar
            // global="true" (settings in custom/settings.json) or global="file" (own shared file: Custom CSS, Add-ons):
            // the tab is the same for all the styles of the template, its sub tab gets a colored icon.

            $groups[$group]['tabs'][] = [
                'id'        => 'attrib-' . $name,
                'label'     => $label,
                'icon'      => self::icon((string) ($fieldset->icon ?? '')),
                'accordion' => (string) ($fieldset->accordion ?? ''),
                'global'    => \in_array((string) ($fieldset->global ?? ''), ['true', 'file'], true),
                'defaults'  => $this->defaults($name),
            ];

            if (!empty($fieldset->groupicon) && empty($groups[$group]['icon'])) {
                $groups[$group]['icon'] = self::icon((string) $fieldset->groupicon);
            }
        }

        // "Menu Assignment" then "Backup" stay last.
        foreach (self::LAST as $id) {
            $group = $groups[$id];
            unset($groups[$id]);
            $groups[$id] = $group;
        }

        return array_values(array_filter($groups, static fn ($g) => $g['tabs']));
    }

    /**
     * Classes of an icon set in templateDetails.xml: "gear" => the Bee icon gear.svg. Templates made before the
     * SVG icons say "fa-regular fa-gear": same file names. Anything else is kept as is (classes of your own CSS).
     */
    private static function icon(string $value): string
    {
        $value = trim(preg_replace('/[^a-z0-9 _-]/i', '', $value));
        $name  = preg_replace('/^(?:fa-(?:solid|regular|light|thin) )?(?:fa-)?/', '', $value);

        if ($name !== '' && is_file(JPATH_ROOT . '/' . \Joomla\Plugin\System\Bee\Bee::MEDIA . '/images/icons/' . $name . '.svg')) {
            return 'bee-icon bee-icon-' . $name;
        }

        return $value;
    }

    /**
     * Overview card: name, description, version, links. Data from templateDetails.xml and bee.json ("about").
     */
    private function overview(): string
    {
        $template = (string) $this->form->getValue('template');
        $file     = JPATH_SITE . '/templates/' . $template . '/templateDetails.xml';
        $xml      = is_file($file) ? simplexml_load_file($file) : null;

        if (!$xml) {
            return '';
        }

        $lang = Factory::getApplication()->getLanguage();
        $lang->load('tpl_' . $template, JPATH_SITE, null, false, true)
            || $lang->load('tpl_' . $template, JPATH_SITE . '/templates/' . $template, null, false, true);

        $e     = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $key   = 'TPL_' . strtoupper($template);
        $name  = $lang->hasKey($key) ? Text::_($key) : (string) $xml->name;
        $theme = AdminContext::theme($this->form);
        $about = (array) ($theme ? ($theme->manifest()['about'] ?? []) : []);
        $info  = (string) ($about['info'] ?? $xml->authorUrl);
        $links = [];

        if ($info !== '') {
            $links[] = [preg_match('#^[a-z]+:#i', $info) ? $info : 'https://' . $info, Text::_('PLG_SYSTEM_BEE_OVERVIEW_INFO'), 'info'];
        }

        if (!empty($about['docs'])) {
            $links[] = [(string) $about['docs'], Text::_('PLG_SYSTEM_BEE_OVERVIEW_DOCS'), 'docs'];
        }

        if (!empty($about['support'])) {
            $links[] = [(string) $about['support'], Text::_('PLG_SYSTEM_BEE_OVERVIEW_SUPPORT'), 'support'];
        } elseif ((string) $xml->authorEmail !== '') {
            $links[] = ['mailto:' . $xml->authorEmail, Text::_('PLG_SYSTEM_BEE_OVERVIEW_SUPPORT'), 'support'];
        }

        $preview = '';

        foreach (['template_preview.webp', 'template_preview.png', 'template_preview.jpg'] as $image) {
            if (is_file(JPATH_ROOT . '/templates/' . $template . '/images/' . $image)) {
                $preview = Uri::root(true) . '/templates/' . $template . '/images/' . $image;
                break;
            }
        }

        $plugin = simplexml_load_file(JPATH_PLUGINS . '/system/bee/bee.xml');
        // label => [value, icon class]
        $meta   = [
            'PLG_SYSTEM_BEE_OVERVIEW_VERSION'   => [(string) $xml->version, 'bee-icon-tag'],
            'PLG_SYSTEM_BEE_OVERVIEW_FRAMEWORK' => [$plugin ? 'Bee ' . $plugin->version : '', 'bee-icon-cube'],
            'PLG_SYSTEM_BEE_OVERVIEW_DATE'      => [(string) $xml->creationDate, 'bee-icon-calendar'],
            'PLG_SYSTEM_BEE_OVERVIEW_AUTHOR'    => [(string) $xml->author, 'bee-icon-user'],
        ];

        $html = '<div class="bee-overview">';

        if ($preview) {
            $html .= '<img class="bee-overview-preview" src="' . $e($preview) . '" alt="">';
        }

        $html .= '<div class="bee-overview-body">'
            . '<p class="bee-overview-kicker">' . $e(Text::_('PLG_SYSTEM_BEE_OVERVIEW_TEMPLATE')) . '</p>'
            . '<h2 class="bee-overview-name">' . $e($name) . '</h2>'
            . '<div class="bee-overview-desc">' . Text::_((string) $xml->description) . '</div>'
            . '<ul class="bee-overview-meta">';

        foreach ($meta as $label => [$value, $icon]) {
            if ($value !== '') {
                $html .= '<li><i class="bee-icon ' . $icon . '" aria-hidden="true"></i>'
                    . '<span class="bee-overview-meta-label">' . $e(Text::_($label)) . '</span>'
                    . '<span class="bee-overview-meta-value">' . $e($value) . '</span></li>';
            }
        }

        $html .= '</ul>';

        if ($links) {
            $html .= '<div class="bee-overview-links">';

            foreach ($links as [$href, $label, $kind]) {
                $icon  = ['info' => 'bee-icon-circle-info', 'docs' => 'bee-icon-book-open', 'support' => 'bee-icon-life-ring'][$kind] ?? 'bee-icon-arrow-up-right-from-square';
                $html .= '<a class="bee-btn is-' . $kind . '" href="' . $e($href) . '" target="_blank" rel="noopener">'
                    . '<i class="bee-icon ' . $icon . '" aria-hidden="true"></i><span class="bee-btn-text">' . $e($label) . '</span></a>';
            }

            $html .= '</div>';
        }

        return $html . '</div></div>';
    }
}
