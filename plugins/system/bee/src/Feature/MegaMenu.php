<?php

/**
 * @package     Bee Framework
 * @license     GNU General Public License version 2 or later
 */

namespace Joomla\Plugin\System\Bee\Feature;

use Joomla\Plugin\System\Bee\Css\Sanitize;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/**
 * Mega menus of the main navigation, set in the Navigation tab of the template style (param "megamenu").
 *
 * Value, per menu module and top level menu item:
 *
 *     { "mod_93": { "item_114": {
 *         "mega": true,
 *         "width": "container",      // auto | container | full | custom
 *         "custom": "760px",         // width when "custom"
 *         "align": "start",          // start | center | end (auto / custom only)
 *         "class": "",               // extra class of the menu item (<li>), also with the mega menu off
 *         "rows": [ { "cols": [ { "span": 4, "title": "", "class": "",
 *             "cells": [ { "type": "items", "ids": [115, 116] },   // these sub items (with their own sub items)
 *                        { "type": "rest" },                      // sub items placed in no "items" cell
 *                        { "type": "module", "id": 42 },
 *                        { "type": "position", "name": "mega-1" } ] } ] } ]
 *     } } }
 *
 * The value is checked once, when the style is compiled (Compiler); a frontend request only reads the result.
 */
final class MegaMenu
{
    public const WIDTHS = ['auto', 'container', 'full', 'custom'];

    public const ALIGNS = ['start', 'center', 'end'];

    public const MAX_ROWS = 6;

    public const MAX_COLS = 6;

    public const MAX_CELLS = 8;

    /**
     * Clean configuration: [moduleId => [itemId => config]], items with the mega menu on or an extra class.
     * null when the style never saved the Navigation builder (older styles: see legacy()).
     */
    public static function normalize($raw): ?array
    {
        if ($raw === null || $raw === '') {
            return null;
        }

        $data = \is_string($raw) ? json_decode($raw, true) : json_decode(json_encode($raw), true);
        $out  = [];

        foreach ((array) $data as $modKey => $items) {
            if (!preg_match('/^mod_(\d+)$/', (string) $modKey, $m) || !\is_array($items)) {
                continue;
            }

            foreach ($items as $itemKey => $config) {
                if (!preg_match('/^item_(\d+)$/', (string) $itemKey, $i) || !\is_array($config)) {
                    continue;
                }

                $config = self::item($config);

                if ($config['mega'] || $config['class'] !== '') {
                    $out[(int) $m[1]][(int) $i[1]] = $config;
                }
            }
        }

        return $out;
    }

    /**
     * One mega menu, values checked.
     */
    public static function item(array $config): array
    {
        $rows = [];

        foreach (\array_slice((array) ($config['rows'] ?? []), 0, self::MAX_ROWS) as $row) {
            $cols = [];

            foreach (\array_slice((array) (((array) $row)['cols'] ?? []), 0, self::MAX_COLS) as $col) {
                $col   = (array) $col;
                $cells = [];

                foreach (\array_slice((array) ($col['cells'] ?? []), 0, self::MAX_CELLS) as $cell) {
                    if ($cell = self::cell((array) $cell)) {
                        $cells[] = $cell;
                    }
                }

                $cols[] = [
                    'span'  => max(0, min(12, (int) ($col['span'] ?? 0))),
                    'title' => mb_substr(trim(strip_tags((string) ($col['title'] ?? ''))), 0, 100),
                    'class' => Sanitize::classes($col['class'] ?? ''),
                    'cells' => $cells,
                ];
            }

            if ($cols) {
                $rows[] = ['cols' => $cols];
            }
        }

        $width = (string) ($config['width'] ?? 'container');
        $align = (string) ($config['align'] ?? 'start');

        return [
            'mega'   => !empty($config['mega']),
            'width'  => \in_array($width, self::WIDTHS, true) ? $width : 'container',
            'custom' => Sanitize::size($config['custom'] ?? ''),
            'align'  => \in_array($align, self::ALIGNS, true) ? $align : 'start',
            'class'  => Sanitize::classes($config['class'] ?? ''),
            'rows'   => $rows,
        ];
    }

    private static function cell(array $cell): ?array
    {
        switch ((string) ($cell['type'] ?? '')) {
            case 'items':
                $ids = array_values(array_unique(array_filter(array_map('intval', (array) ($cell['ids'] ?? [])))));

                return $ids ? ['type' => 'items', 'ids' => $ids] : null;

            case 'rest':
                return ['type' => 'rest'];

            case 'module':
                $id = (int) ($cell['id'] ?? 0);

                return $id > 0 ? ['type' => 'module', 'id' => $id] : null;

            case 'position':
                $name = Sanitize::ident($cell['name'] ?? '');

                return $name !== '' && $name !== Menu::POSITION ? ['type' => 'position', 'name' => $name] : null;
        }

        return null;
    }

    /**
     * Mega menu of a menu item set the Bee 2.0 way (menu item, tab Bee: bee_mega, bee_mega_columns,
     * bee_mega_width, bee_mega_position), as a configuration: the sub items in N columns, then the position.
     * Used until the style saves the Navigation builder, which starts from it.
     *
     * @param  int[]  $childIds  direct sub items, in order
     */
    public static function legacy(Registry $params, array $childIds): ?array
    {
        if (!$params->get('bee_mega', 0)) {
            return null;
        }

        $count = max(1, min(self::MAX_COLS, (int) $params->get('bee_mega_columns', 3)));
        $width = Sanitize::size($params->get('bee_mega_width', ''));
        $rows  = [];

        if ($childIds) {
            $cols = [];

            foreach (array_chunk($childIds, (int) ceil(\count($childIds) / $count)) as $chunk) {
                $cols[] = ['cells' => [['type' => 'items', 'ids' => $chunk]]];
            }

            $rows[] = ['cols' => $cols];
        }

        if ($position = Sanitize::ident($params->get('bee_mega_position', ''))) {
            $rows[] = ['cols' => [['cells' => [['type' => 'position', 'name' => $position]]]]];
        }

        return self::item([
            'mega'   => true,
            'width'  => $width !== '' ? 'custom' : 'container',
            'custom' => $width,
            'align'  => 'center',
            'rows'   => $rows,
        ]);
    }

    /**
     * The panel of a top level menu node: cells point to nodes of its sub tree (Menu::items()).
     * Empty columns / rows are dropped; null when nothing is left to show.
     */
    public static function resolve(array $config, array $node): ?array
    {
        // Every node of the sub tree by id, and the sub items placed in an "items" cell.
        $index  = [];
        $walk   = static function (array $nodes) use (&$walk, &$index): void {
            foreach ($nodes as $child) {
                $index[$child['id']] = $child;
                $walk($child['children']);
            }
        };
        $walk($node['children']);

        $placed = [];

        foreach ($config['rows'] as $row) {
            foreach ($row['cols'] as $col) {
                foreach ($col['cells'] as $cell) {
                    if ($cell['type'] === 'items') {
                        array_push($placed, ...$cell['ids']);
                    }
                }
            }
        }

        $rows = [];

        foreach ($config['rows'] as $row) {
            $cols = [];

            foreach ($row['cols'] as $col) {
                $cells = [];

                foreach ($col['cells'] as $cell) {
                    if ($cell['type'] === 'items' || $cell['type'] === 'rest') {
                        $items = $cell['type'] === 'items'
                            ? array_values(array_filter(array_map(static fn ($id) => $index[$id] ?? null, $cell['ids'])))
                            : array_values(array_filter($node['children'], static fn ($child) => !\in_array($child['id'], $placed, true)));

                        if ($items) {
                            $cells[] = ['type' => 'items', 'items' => $items];
                        }
                    } else {
                        $cells[] = $cell;
                    }
                }

                if ($cells || $col['title'] !== '') {
                    $cols[] = ['span' => $col['span'], 'title' => $col['title'], 'class' => $col['class'], 'cells' => $cells];
                }
            }

            if ($cols) {
                $rows[] = ['cols' => $cols];
            }
        }

        if (!$rows) {
            return null;
        }

        return ['width' => $config['width'], 'custom' => $config['custom'], 'align' => $config['align'], 'rows' => $rows];
    }
}
