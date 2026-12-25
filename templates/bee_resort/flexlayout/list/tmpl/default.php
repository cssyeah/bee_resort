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

$on      = static fn (string $part, $default = 1) => (bool) $styleconfig->get('show_' . $part, $default);
$style   = (string) $styleconfig->get('item_style', 'feature');
$columns = $style === 'timeline' ? 1 : (int) $styleconfig->get('columns', 3);
$items   = Bee::items($styleconfig);

if (!$items) {
    return;
}

// Stats stay two by two on phones.
$column  = $style === 'stat' ? 'col-6 col-lg-' . intdiv(12, max(1, $columns)) : Bee::columns($columns);
$content = '<div class="row br-grid br-list br-list-' . Bee::e($style) . '">';

foreach ($items as $item) {
    $icon   = $on('icon') ? Bee::icon($item->get('icon_class') ?: $item->get('icon')) : '';
    $marker = $on('marker') && (string) $item->get('marker', '') !== '' ? '<span class="br-marker">' . Bee::e($item->get('marker')) . '</span>' : '';
    $title  = $on('title') && (string) $item->get('title', '') !== '' ? '<h3 class="br-item-title">' . Bee::e($item->get('title')) . '</h3>' : '';
    $text   = $on('text') && (string) $item->get('text', '') !== '' ? '<p class="br-item-text">' . Bee::text($item->get('text')) . '</p>' : '';
    $button = $on('button', 0) ? Bee::button($item->get('button'), $item->get('link'), $styleconfig->get('button_style', 'btn-outline-primary')) : '';
    $stars  = $style === 'testimonial' && $on('stars') ? '<span class="br-stars" role="img" aria-label="5 / 5">★★★★★</span>' : '';

    $content .= '<div class="' . $column . '"><div class="br-item" data-reveal>';
    $content .= $style === 'testimonial'
        ? $stars . $text . str_replace(['<h3', '</h3>'], ['<p', '</p>'], $title) . $button
        : $icon . $marker . '<div class="br-item-body">' . $title . $text . $button . '</div>';
    $content .= '</div></div>';
}

$content .= '</div>';

echo Bee::open($module, $params, 'list'), Bee::layout($params, $styleconfig, $content), Bee::close();
