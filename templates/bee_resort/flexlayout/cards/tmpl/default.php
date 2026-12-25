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

$display = (string) $styleconfig->get('display', 'grid');
$columns = (int) $styleconfig->get('columns', 3);
$options = ['style' => $display === 'rows' ? 'row' : (string) $styleconfig->get('card_style', 'plain'), 'heading' => 'h3'];

foreach (['image' => 1, 'tag' => 0, 'label' => 0, 'title' => 1, 'meta' => 0, 'text' => 1, 'price' => 0, 'button' => 1] as $part => $default) {
    $options['show_' . $part] = (int) $styleconfig->get('show_' . $part, $default);
}

foreach (['ratio' => '4x3', 'title_style' => 'light', 'meta_position' => 'below', 'button_style' => 'btn-link'] as $name => $default) {
    $options[$name] = (string) $styleconfig->get($name, $default);
}

$options['button2']     = $styleconfig->get('card_button2', '');
$options['button2_url'] = $styleconfig->get('card_button2_url', '');

if ($styleconfig->get('source', 'manual') === 'articles') {
    $cards = Bee::articles([
        'catid'    => (array) $styleconfig->get('catid', []),
        'count'    => (int) $styleconfig->get('count', 3),
        'ordering' => $styleconfig->get('ordering', 'manual'),
        'featured' => (int) $styleconfig->get('featured', 0),
        'meta'     => $styleconfig->get('meta', ''),
        'button'   => $styleconfig->get('button_label', ''),
    ]);
} else {
    $cards = array_map(static fn ($item) => ['meta' => Bee::lines($item->get('meta', ''))] + $item->toArray(), Bee::items($styleconfig));
}

if (!$cards) {
    return;
}

$filter = '';
$target = 'cards-' . (int) $module->id;

if ($display === 'grid' && $styleconfig->get('show_filter', 0)) {
    $categories = [];

    foreach ($cards as $card) {
        if (($card['category'] ?? '') !== '') {
            $categories[Bee::slug($card['category'])] = $card['category'];
        }
    }

    $filter = \count($categories) > 1 ? Bee::filter($categories, $target) : '';
}

$html = [];

foreach ($cards as $i => $card) {
    $html[] = Bee::card($card, ['reverse' => $i % 2 === 1] + $options);
}

if ($display === 'slider') {
    $content = Bee::slider($html, $columns);
} elseif ($display === 'rows') {
    $content = '<div class="br-rows">' . implode('', $html) . '</div>';
} else {
    $content = $filter . '<div class="row br-grid" id="' . $target . '">';

    foreach ($html as $i => $card) {
        $content .= '<div class="' . Bee::columns($columns) . '" data-category="' . Bee::e(Bee::slug($cards[$i]['category'] ?? '')) . '">' . $card . '</div>';
    }

    $content .= '</div>';
}

echo Bee::open($module, $params, 'cards'), Bee::layout($params, $styleconfig, $content), Bee::close();
