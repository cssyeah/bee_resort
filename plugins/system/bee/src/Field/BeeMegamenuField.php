<?php

/**
 * @package     Bee Framework
 * @license     GNU General Public License version 2 or later
 */

namespace Joomla\Plugin\System\Bee\Field;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Plugin\System\Bee\Feature\Menu;
use Joomla\Plugin\System\Bee\Feature\MegaMenu;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/**
 * Mega menu builder of the main navigation (Navigation tab), stored in the template style as in Bee 1:
 *
 *     <field name="megamenu" type="BeeMegamenu" filter="raw" />
 *
 * The <bee-megamenu> element gets the menu modules of the "mainmenu" position with their items, the site
 * modules and the template positions. Value: see Feature\MegaMenu.
 */
class BeeMegamenuField extends BeeComponentField
{
    protected $type = 'BeeMegamenu';

    protected string $tag = 'bee-megamenu';

    public function renderField($options = [])
    {
        $doc = Factory::getApplication()->getDocument();
        $db  = Factory::getContainer()->get(DatabaseInterface::class);

        $menus  = $this->menus($db);
        $legacy = $this->legacy($menus);   // also drops the item params from $menus

        $doc->addScriptOptions('bee.megamenu', [
            'menus'     => $menus,
            'modules'   => $this->modules($db),
            'positions' => $this->positions(),
            'legacy'    => (object) $legacy,
            'newModule' => 'index.php?option=com_modules&view=select&client_id=0',
            'limits'    => ['rows' => MegaMenu::MAX_ROWS, 'cols' => MegaMenu::MAX_COLS, 'cells' => MegaMenu::MAX_CELLS],
        ]);

        foreach (
            [
                'PLG_SYSTEM_BEE_MEGA_NO_MENU', 'PLG_SYSTEM_BEE_MEGA_ENABLE', 'PLG_SYSTEM_BEE_MEGA_WIDTH', 'PLG_SYSTEM_BEE_MEGA_FLUID', 'PLG_SYSTEM_BEE_MEGA_WIDTH_AUTO',
                'PLG_SYSTEM_BEE_MEGA_WIDTH_CONTAINER', 'PLG_SYSTEM_BEE_MEGA_WIDTH_FULL', 'PLG_SYSTEM_BEE_MEGA_WIDTH_CUSTOM', 'PLG_SYSTEM_BEE_MEGA_ALIGN',
                'PLG_SYSTEM_BEE_MEGA_ALIGN_START', 'PLG_SYSTEM_BEE_MEGA_ALIGN_CENTER', 'PLG_SYSTEM_BEE_MEGA_ALIGN_END', 'PLG_SYSTEM_BEE_MEGA_CLASS',
                'PLG_SYSTEM_BEE_MEGA_QUICK', 'PLG_SYSTEM_BEE_MEGA_QUICK_CONFIRM', 'PLG_SYSTEM_BEE_MEGA_COLUMNS_N', 'PLG_SYSTEM_BEE_MEGA_ADD_ROW',
                'PLG_SYSTEM_BEE_MEGA_ADD_COL', 'PLG_SYSTEM_BEE_MEGA_DELETE_ROW', 'PLG_SYSTEM_BEE_MEGA_DELETE_COL', 'PLG_SYSTEM_BEE_MEGA_MOVE_UP',
                'PLG_SYSTEM_BEE_MEGA_MOVE_DOWN', 'PLG_SYSTEM_BEE_MEGA_MOVE_LEFT', 'PLG_SYSTEM_BEE_MEGA_MOVE_RIGHT', 'PLG_SYSTEM_BEE_MEGA_COL_TITLE',
                'PLG_SYSTEM_BEE_MEGA_COL_WIDTH', 'PLG_SYSTEM_BEE_MEGA_COL_AUTO', 'PLG_SYSTEM_BEE_MEGA_ADD_CELL', 'PLG_SYSTEM_BEE_MEGA_CELL_ITEMS',
                'PLG_SYSTEM_BEE_MEGA_CELL_REST', 'PLG_SYSTEM_BEE_MEGA_CELL_REST_DESC', 'PLG_SYSTEM_BEE_MEGA_CELL_MODULE', 'PLG_SYSTEM_BEE_MEGA_CELL_POSITION',
                'PLG_SYSTEM_BEE_MEGA_SELECT_MODULE', 'PLG_SYSTEM_BEE_MEGA_SELECT_POSITION', 'PLG_SYSTEM_BEE_MEGA_NEW_MODULE', 'PLG_SYSTEM_BEE_MEGA_MODULE_NOTE',
                'PLG_SYSTEM_BEE_MEGA_NO_CHILDREN', 'PLG_SYSTEM_BEE_MEGA_HIDDEN', 'PLG_SYSTEM_BEE_MEGA_IN_COL', 'PLG_SYSTEM_BEE_MEGA_EMPTY_COL',
                'PLG_SYSTEM_BEE_MEGA_REMOVE', 'PLG_SYSTEM_BEE_MEGA_MENU', 'PLG_SYSTEM_BEE_MEGA_OFF_DESC', 'PLG_SYSTEM_BEE_MEGA_MOBILE_NOTE',
            ] as $key
        ) {
            Text::script($key);
        }

        return parent::renderField($options);
    }

    /**
     * Value as saved; '' (never saved: the builder starts from the menu item settings) stays ''.
     */
    protected function getInput()
    {
        if ($this->value === null || $this->value === '') {
            $this->value = '';
        }

        return parent::getInput();
    }

    /**
     * Published Menu modules of the "mainmenu" position, with their items (as mod_menu lists them:
     * start / end level, base item): [{id, title, items: [{id, parent, title, level, type}]}].
     */
    private function menus(DatabaseInterface $db): array
    {
        $position = Menu::POSITION;
        $query    = $db->getQuery(true)
            ->select($db->quoteName(['id', 'title', 'params']))
            ->from($db->quoteName('#__modules'))
            ->where($db->quoteName('client_id') . ' = 0')
            ->where($db->quoteName('published') . ' = 1')
            ->where($db->quoteName('module') . ' = ' . $db->quote('mod_menu'))
            ->where($db->quoteName('position') . ' = :position')
            ->bind(':position', $position)
            ->order($db->quoteName('ordering') . ' ASC');

        $out = [];

        foreach ($db->setQuery($query)->loadObjectList() as $module) {
            $params   = new Registry($module->params);
            $menutype = (string) $params->get('menutype', 'mainmenu');
            $start    = max(1, (int) $params->get('startLevel', 1));
            $end      = (int) $params->get('endLevel', 0);
            $base     = (int) $params->get('base', 0);

            $query = $db->getQuery(true)
                ->select($db->quoteName(['id', 'parent_id', 'title', 'level', 'type', 'lft', 'rgt', 'params']))
                ->from($db->quoteName('#__menu'))
                ->where($db->quoteName('menutype') . ' = :menutype')
                ->where($db->quoteName('client_id') . ' = 0')
                ->where($db->quoteName('published') . ' = 1')
                ->bind(':menutype', $menutype)
                ->order($db->quoteName('lft') . ' ASC');

            $rows  = $db->setQuery($query)->loadObjectList();
            $range = null;

            foreach ($rows as $row) {
                if ($base && (int) $row->id === $base) {
                    $range = [(int) $row->lft, (int) $row->rgt];
                }
            }

            $items = [];

            foreach ($rows as $row) {
                $level = (int) $row->level;

                if ($level < $start || ($end && $level > $end) || ($range && ((int) $row->lft <= $range[0] || (int) $row->rgt >= $range[1]))) {
                    continue;
                }

                $items[] = [
                    'id'     => (int) $row->id,
                    'parent' => (int) $row->parent_id,
                    'title'  => (string) $row->title,
                    'level'  => $level,
                    'type'   => (string) $row->type,
                    'params' => (string) $row->params,
                ];
            }

            $out[] = ['id' => (int) $module->id, 'title' => (string) $module->title, 'items' => $items];
        }

        return $out;
    }

    /**
     * Site modules a mega column can show: [{id, title, position, module}], published, not the main menu.
     */
    private function modules(DatabaseInterface $db): array
    {
        $query = $db->getQuery(true)
            ->select($db->quoteName(['id', 'title', 'position', 'module']))
            ->from($db->quoteName('#__modules'))
            ->where($db->quoteName('client_id') . ' = 0')
            ->where($db->quoteName('published') . ' = 1')
            ->order($db->quoteName('position') . ' ASC, ' . $db->quoteName('title') . ' ASC');

        $out = [];

        foreach ($db->setQuery($query)->loadObjectList() as $row) {
            if ($row->position === Menu::POSITION && $row->module === 'mod_menu') {
                continue;
            }

            $out[] = ['id' => (int) $row->id, 'title' => (string) $row->title, 'position' => (string) $row->position, 'module' => (string) $row->module];
        }

        return $out;
    }

    /**
     * Positions of the template (and of its parent), except the main menu one.
     */
    private function positions(): array
    {
        $theme = AdminContext::theme($this->form);
        $names = [];

        foreach ($theme ? array_unique(array_filter([$theme->name, $theme->parent])) : [] as $template) {
            $file = JPATH_SITE . '/templates/' . $template . '/templateDetails.xml';
            $xml  = is_file($file) ? simplexml_load_file($file) : null;

            foreach ($xml ? $xml->positions->position ?? [] : [] as $position) {
                $names[] = (string) $position;
            }
        }

        return array_values(array_diff(array_unique($names), [Menu::POSITION, 'debug']));
    }

    /**
     * Mega menus set in the menu items (Bee 2.0, tab Bee), as builder values: the starting point of a style
     * that never saved the builder. {mod_<id>: {item_<id>: config}}
     */
    private function legacy(array &$menus): array
    {
        $out = [];

        foreach ($menus as &$menu) {
            foreach ($menu['items'] as &$item) {
                $params = new Registry($item['params']);
                unset($item['params']);

                $children = array_values(array_map(
                    static fn ($child) => $child['id'],
                    array_filter($menu['items'], static fn ($child) => $child['parent'] === $item['id'])
                ));

                if ($config = MegaMenu::legacy($params, $children)) {
                    $out['mod_' . $menu['id']]['item_' . $item['id']] = $config;
                }
            }

            unset($item);
        }

        unset($menu);

        return $out;
    }
}
