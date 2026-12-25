<?php

/**
 * Bee Resort - flex layout. Settings: config.xml of this folder and the Extra Settings of the module.
 * Owl Carousel comes from add-ons/owl-carousel/ and is only loaded on pages with a slideshow (started in js/template.js).
 *
 * @var \stdClass                 $module
 * @var \Joomla\Registry\Registry $params       module settings
 * @var \Joomla\Registry\Registry $styleconfig  settings of config.xml
 */

use BeeResortHelper as Bee;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

require_once JPATH_ROOT . '/templates/bee_resort/helper.php';

$items = array_values(array_filter(Bee::items($styleconfig), static fn ($item) => (string) $item->get('image', '') !== ''));

if (!$items) {
    return;
}

$many = \count($items) > 1;

if ($many) {
    $path = 'templates/bee_resort/add-ons/owl-carousel/';
    Factory::getApplication()->getDocument()->getWebAssetManager()
        ->registerAndUseStyle('bee_resort.owl-carousel', $path . 'owl.carousel.min.css')
        ->registerAndUseScript('bee_resort.owl-carousel', $path . 'owl.carousel.min.js', [], ['defer' => true], ['jquery']);
}

$get    = static fn (string $name, int $default, int $min, int $max) => min($max, max($min, (int) ($styleconfig->get($name, $default) === '' ? $default : $styleconfig->get($name, $default))));
$on     = static fn (string $name, int $default = 1) => (bool) $styleconfig->get($name, $default);
$center = $styleconfig->get('align', 'start') === 'center';
$style  = (string) $styleconfig->get('dots_style', 'dots');
$dots   = $on('show_dots') && $many;
$arrows = $on('show_arrows') && $many;
$class  = ['br-slideshow', $center ? 'is-center text-center' : 'is-start', $styleconfig->get('valign', 'end') === 'center' ? 'is-middle' : 'is-bottom'];

if ($dots) {
    $class[] = 'has-dots dots-' . preg_replace('/[^a-z]/', '', $style);
}

if ($arrows) {
    $class[] = 'arrows-' . ($styleconfig->get('arrows_position', 'sides') === 'bottom' ? 'bottom' : 'sides') . ($on('arrows_hover') ? ' arrows-hover' : '') . ($on('arrows_mobile', 0) ? '' : ' no-arrows-mobile');
}

$options = [
    'nav' => $arrows, 'dots' => $dots, 'dotsData' => $dots && \in_array($style, ['numbers', 'names'], true), 'loop' => $on('loop'), 'fade' => $styleconfig->get('effect', 'fade') === 'fade',
    'speed' => $get('speed', 800, 100, 3000), 'autoplay' => $on('autoplay'), 'ring' => $dots && $style === 'dots', 'progress' => $on('progress'), 'interval' => $get('interval', 6, 2, 60) * 1000, 'pause' => $on('pause'), 'drag' => $on('drag'),
    'prev' => Text::_('TPL_BEE_RESORT_PREVIOUS'), 'next' => Text::_('TPL_BEE_RESORT_NEXT'), 'slide' => Text::_('TPL_BEE_RESORT_SLIDE'),
];
$vars = '--br-h:' . $get('height', 75, 30, 100) . ';--br-h-mobile:' . $get('height_mobile', 75, 30, 100) . ';--br-shade:' . $get('overlay', 50, 0, 90) / 100;
?>
<section class="<?php echo implode(' ', $class); ?>" id="<?php echo Bee::e($params->get('bee_anchor') ?: 'slideshow-' . (int) $module->id); ?>" style="<?php echo $vars; ?>" aria-roledescription="carousel" aria-label="<?php echo Bee::e($module->title); ?>">
    <div class="br-slideshow-track<?php echo $many ? ' owl-carousel' : ''; ?>"<?php echo $many ? ' data-slideshow="' . Bee::e(json_encode($options)) . '"' : ''; ?>>
        <?php foreach ($items as $i => $item) : ?>
            <?php
            $tag  = $i === 0 && $on('h1', 0) ? 'h1' : 'h2';
            $mark = $item->get('title_style') === 'wordmark';
            $name = $style === 'numbers' ? str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) : (trim(strip_tags((string) ($item->get('nav') ?: $item->get('title')))) ?: (string) ($i + 1));
            ?>
            <div class="br-slide" data-dot="<?php echo Bee::e('<button type="button">' . Bee::e($name) . '</button>'); ?>">
                <?php echo Bee::image($item->get('image'), $item->get('alt', ''), $i === 0 && $module->position === 'hero'); ?>
                <div class="container br-slide-body">
                    <?php if ($on('show_label') && $item->get('label')) : ?>
                        <p class="br-label"><?php echo Bee::text($item->get('label')); ?></p>
                    <?php endif; ?>
                    <?php if ($on('show_title') && $item->get('title')) : ?>
                        <<?php echo $tag; ?> class="<?php echo $mark ? 'br-wordmark' : 'br-slide-title'; ?>"><?php echo Bee::text($item->get('title')); ?></<?php echo $tag; ?>>
                    <?php endif; ?>
                    <?php if ($on('show_text') && $item->get('text')) : ?>
                        <p class="<?php echo $mark ? 'br-wordmark-sub' : 'br-slide-text'; ?>"><?php echo Bee::text($item->get('text')); ?></p>
                    <?php endif; ?>
                    <?php if ($on('show_buttons') && ($item->get('button') || $item->get('button2'))) : ?>
                        <div class="br-buttons d-flex flex-wrap gap-3<?php echo $center ? ' justify-content-center' : ''; ?>"><?php echo Bee::button($item->get('button'), $item->get('link'), 'btn-secondary'), Bee::button($item->get('button2'), $item->get('link2'), 'btn-outline-primary'); ?></div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>
