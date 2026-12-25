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

$on     = static fn (string $part, $default = 1) => (bool) $styleconfig->get('show_' . $part, $default);
$type   = (string) $styleconfig->get('arrangement', 'aside');
$noBtn  = clone $params;
$noBtn->set('mod_btn_label', '');
$noCfg  = clone $styleconfig;
$noCfg->set('btn2_label', '');

$body   = trim((string) $styleconfig->get('body', ''));
$text   = $on('text') && $body !== '' ? '<div class="br-text' . ($styleconfig->get('lead', 0) ? ' has-lead' : '') . '">' . $body . '</div>' : '';
$hours  = $on('hours', 0) && $styleconfig->get('hours') ? '<p class="br-hours">' . Bee::text($styleconfig->get('hours')) . '</p>' : '';
$btns   = $on('buttons') ? Bee::buttons($params, $styleconfig) : '';
$btns   = $btns !== '' ? '<div class="br-buttons d-flex flex-wrap align-items-center gap-3' . ($type === 'center' ? ' justify-content-center' : '') . '">' . $btns . '</div>' : '';
$news   = $on('newsletter', 0) ? Bee::newsletter($styleconfig, 'news-' . (int) $module->id, $type === 'inline' ? 'btn-warning' : 'btn-primary') : '';
$image  = $on('image') ? Bee::image($styleconfig->get('image'), $styleconfig->get('image_alt', '')) : '';
$media  = $image !== '' ? '<div class="br-ratio-' . Bee::e($styleconfig->get('image_ratio', '4x5')) . '" data-reveal>' . $image . '</div>' : '';
$place  = $type === 'center' ? 'center' : 'aside';
$head   = Bee::heading($noBtn, $noCfg, $place);

if ($type === 'inline') {
    echo '<div class="br-inline">' . $head . $text . $news . $btns . '</div>';

    return;
}

$class = 'is-' . $type;
$style = $type === 'center' && $styleconfig->get('min_height') ? ' is-banner-' . (int) $styleconfig->get('min_height') : '';

echo Bee::open($module, $params, 'content', $class . $style);

switch ($type) {
    case 'media-start':
    case 'media-end':
        ?>
        <div class="row br-split align-items-center">
            <div class="col-12 col-lg-6<?php echo $type === 'media-end' ? ' order-lg-2' : ''; ?>"><?php echo $media; ?></div>
            <div class="col-12 col-lg-6"><?php echo $head, $text, $hours, $btns; ?></div>
        </div>
        <?php
        break;

    case 'aside-media':
        ?>
        <div class="row br-split">
            <div class="col-12 col-lg-3"><?php echo $head, $hours, $btns; ?></div>
            <div class="col-12 col-lg-9"><?php echo $media; ?></div>
        </div>
        <?php
        break;

    case 'center':
        ?>
        <div class="br-narrow text-center">
            <?php echo $head; ?>
            <?php if ($on('quote', 0) && $styleconfig->get('quote')) : ?>
                <figure class="br-quote" data-reveal>
                    <blockquote class="br-statement"><?php echo Bee::text($styleconfig->get('quote')); ?></blockquote>
                    <?php if ($on('author') && $styleconfig->get('author')) : ?>
                        <figcaption><span class="br-label"><?php echo Bee::e($styleconfig->get('author')); ?></span> <small><?php echo Bee::e($styleconfig->get('role')); ?></small></figcaption>
                    <?php endif; ?>
                </figure>
            <?php endif; ?>
            <?php echo $text, $hours, $news, $btns; ?>
        </div>
        <?php
        break;

    default:
        ?>
        <div class="row br-split">
            <div class="col-12 col-lg-3"><?php echo $head; ?></div>
            <div class="col-12 col-lg-9"><div class="br-measure" data-reveal><?php echo $text, $hours, $news, $btns; ?></div></div>
        </div>
        <?php
}

echo Bee::close();
