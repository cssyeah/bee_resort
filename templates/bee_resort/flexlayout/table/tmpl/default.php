<?php

/**
 * Bee Resort - flex layout. Settings: config.xml of this folder and the Extra Settings of the module.
 *
 * @var \stdClass                 $module
 * @var \Joomla\Registry\Registry $params       module settings
 * @var \Joomla\Registry\Registry $styleconfig  settings of config.xml
 */

use BeeResortHelper as Bee;

\defined('_JEXEC') or die;

require_once JPATH_ROOT . '/templates/bee_resort/helper.php';

$rows = array_map(
    static fn ($line) => array_map('trim', explode('|', trim($line, " |\t"))),
    array_filter(preg_split('/\r?\n/', (string) $styleconfig->get('rows', '')), 'trim')
);

if (!$rows) {
    return;
}

$cells   = static fn (array $row, string $tag) => '<tr>' . implode('', array_map(static fn ($cell) => '<' . $tag . '>' . Bee::e(html_entity_decode($cell, ENT_QUOTES, 'UTF-8')) . '</' . $tag . '>', $row)) . '</tr>';
$head    = $styleconfig->get('first_header', 1) ? '<thead>' . str_replace('<th>', '<th scope="col">', $cells(array_shift($rows), 'th')) . '</thead>' : '';
$content = '<div class="table-responsive" data-reveal><table class="table br-table">' . $head . '<tbody>' . implode('', array_map(static fn ($row) => $cells($row, 'td'), $rows)) . '</tbody></table></div>';

echo Bee::open($module, $params, 'data'), Bee::layout($params, $styleconfig, $content), Bee::close();
