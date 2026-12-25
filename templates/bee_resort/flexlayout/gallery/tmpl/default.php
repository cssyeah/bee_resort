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

$items = Bee::items($styleconfig);

if (!$items) {
    return;
}

$target     = 'gallery-' . (int) $module->id;
$categories = [];
$content    = '';

foreach ($items as $item) {
    $category = (string) $item->get('category', '');

    if ($category !== '') {
        $categories[Bee::slug($category)] = $category;
    }

    $content .= '<figure class="br-gallery-item' . ($item->get('size') ? ' is-' . Bee::e($item->get('size')) : '') . '" data-category="' . Bee::e(Bee::slug($category)) . '">'
        . ($styleconfig->get('lightbox', 1) ? Bee::zoom($item->get('image'), $item->get('alt', '')) : Bee::image($item->get('image'), $item->get('alt', ''))) . '</figure>';
}

$filter  = $styleconfig->get('show_filter', 1) && \count($categories) > 1 ? Bee::filter($categories, $target) : '';
$content = $filter . '<div class="br-gallery columns-' . (int) $styleconfig->get('columns', 4) . '" id="' . $target . '">' . $content . '</div>';
$place   = $styleconfig->get('heading_position', 'none');
$styleconfig->set('heading_position', $place);

echo Bee::open($module, $params, 'photos'), Bee::layout($params, $styleconfig, $content), Bee::close();
