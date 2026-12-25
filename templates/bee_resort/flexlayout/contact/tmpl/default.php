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

$form = $styleconfig->get('show_form', 1)
    ? Bee::contactForm((int) $styleconfig->get('contact_id', 0), ['subject' => $styleconfig->get('subject', ''), 'button' => $styleconfig->get('submit_label', '')])
    : '';

$items = $styleconfig->get('show_info', 1) ? Bee::items($styleconfig) : [];

echo Bee::open($module, $params, 'contact');

if ($items) : ?>
    <div class="row br-split">
        <div class="col-12 col-lg-3">
            <div class="br-info br-sticky">
                <?php foreach ($items as $item) : ?>
                    <div>
                        <h3 class="br-label"><?php echo Bee::e($item->get('title')); ?></h3>
                        <div><?php echo Bee::contactText($item->get('text')); ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="col-12 col-lg-9"><?php echo Bee::heading($params, $styleconfig, 'top'), $form; ?></div>
    </div>
<?php else :
    echo Bee::layout($params, $styleconfig, $form);
endif;

echo Bee::close();
