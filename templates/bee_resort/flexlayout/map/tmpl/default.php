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

$content = '';
$address = trim((string) $styleconfig->get('address', ''));

if ($styleconfig->get('show_map', 1) && $address !== '') {
    $src      = 'https://maps.google.com/maps?q=' . rawurlencode($address) . '&z=' . max(1, min(20, (int) $styleconfig->get('zoom', 12))) . '&output=embed';
    $content .= '<div class="ratio ratio-16x9 br-map-frame"><iframe title="' . Bee::e($address) . '" src="' . Bee::e($src) . '" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe></div>';
}

if ($styleconfig->get('show_directions', 1) && ($items = Bee::items($styleconfig))) {
    $content .= '<div class="row br-grid br-directions">';

    foreach ($items as $item) {
        $content .= '<div class="col-12 col-md-4"><div class="br-direction"><strong>' . Bee::e($item->get('title')) . '</strong><span>' . Bee::text($item->get('text')) . '</span></div></div>';
    }

    $content .= '</div>';
}

echo Bee::open($module, $params, 'map'), Bee::layout($params, $styleconfig, $content), Bee::close();
