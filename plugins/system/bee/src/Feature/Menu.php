<?php

/**
 * @package     Bee Framework
 * @license     GNU General Public License version 2 or later
 */

namespace Joomla\Plugin\System\Bee\Feature;

use Joomla\CMS\Application\CMSApplicationInterface;
use Joomla\CMS\Helper\ModuleHelper;
use Joomla\Module\Menu\Site\Helper\MenuHelper;
use Joomla\Plugin\System\Bee\Css\Sanitize;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/**
 * Main navigation data: the first "Menu" module published in the "mainmenu" position,
 * as a tree of plain arrays (the markup lives in layouts/bee/nav.php).
 */
final class Menu
{
    public const POSITION = 'mainmenu';

    /**
     * @param  array|null  $mega  mega menus of the style (compiled, see MegaMenu::normalize()); null when the
     *                            style never saved the Navigation builder: the menu item settings are used.
     */
    public static function items(CMSApplicationInterface $app, ?array $mega = null): array
    {
        $module = null;

        foreach (ModuleHelper::getModules(self::POSITION) as $candidate) {
            if ($candidate->module === 'mod_menu') {
                $module = $candidate;
                break;
            }
        }

        if (!$module) {
            return [];
        }

        $params = new Registry($module->params);
        $list   = MenuHelper::getList($params);

        if (!$list) {
            return [];
        }

        $active   = MenuHelper::getActive($params);
        $activeId = $active ? (int) $active->id : 0;
        $path     = $active ? array_map('intval', (array) $active->tree) : [];
        $nodes    = [];
        $children = [];
        $legacy   = [];

        foreach ($list as $item) {
            $itemParams = $item->getParams();
            $type       = (string) $item->type;
            $linked     = !\in_array($type, ['separator', 'heading'], true);

            $nodes[(int) $item->id] = [
                'id'       => (int) $item->id,
                'parent'   => (int) $item->parent_id,
                // MenuHelper already escapes titles; decode so the layout escapes exactly once.
                'title'    => html_entity_decode((string) $item->title, ENT_QUOTES, 'UTF-8'),
                'url'      => $linked ? (string) $item->flink : '',
                'target'   => (int) $item->browserNav === 1 ? '_blank' : '',
                'type'     => $type,
                'class'    => Sanitize::classes($item->anchor_css ?? ''),
                'icon'     => Sanitize::classes($itemParams->get('bee_icon', '')),
                'desc'     => trim(strip_tags((string) $itemParams->get('bee_desc', ''))),
                'current'  => (int) $item->id === $activeId,
                'active'   => \in_array((int) $item->id, $path, true),
                'mega'     => null,
                'extra'    => '',
                'children' => [],
            ];

            $legacy[(int) $item->id] = $itemParams;
        }

        foreach ($nodes as $id => $node) {
            $children[$node['parent']][] = $id;
        }

        $build = static function (int $parent) use (&$build, &$nodes, $children): array {
            $tree = [];

            foreach ($children[$parent] ?? [] as $id) {
                $node             = $nodes[$id];
                $node['children'] = $build($id);
                $tree[]           = $node;
            }

            return $tree;
        };

        // Roots: items whose parent is not in the list (works with any start level).
        $tree = [];

        foreach ($nodes as $id => $node) {
            if (!isset($nodes[$node['parent']])) {
                $node['children'] = $build($id);
                $config           = $mega === null
                    ? MegaMenu::legacy($legacy[$id], array_column($node['children'], 'id'))
                    : ($mega[(int) $module->id][$id] ?? null);
                $node['mega']     = $config && $config['mega'] ? MegaMenu::resolve($config, $node) : null;
                $node['extra']    = $config['class'] ?? '';
                $tree[]           = $node;
            }
        }

        return $tree;
    }
}
