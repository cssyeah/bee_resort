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

$rows = array_map(static fn ($item) => [$item->get('question', ''), (string) $item->get('answer', '')], Bee::items($styleconfig));

if (!$rows) {
    return;
}

$content = Bee::accordion($rows, 'faq-' . (int) $module->id, (bool) $styleconfig->get('first_open', 0));

echo Bee::open($module, $params, 'faq'), Bee::layout($params, $styleconfig, $content), Bee::close();
