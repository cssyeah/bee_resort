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

// The article draws its own header (room, story).
if (Bee::isDetail()) {
    return;
}

$on     = static fn (string $part, $default = 1) => (bool) $styleconfig->get('show_' . $part, $default);
$menu   = \Joomla\CMS\Factory::getApplication()->getMenu()->getActive();
$page   = $styleconfig->get('source', 'menu') === 'menu' ? $menu : null;
$title  = $page ? (trim((string) $page->getParams()->get('page_heading', '')) ?: $page->title) : ($params->get('mod_heading') ?: $module->title);
$desc   = $page ? trim((string) $page->getParams()->get('bee_masthead_desc', '')) : trim((string) $params->get('mod_desc', ''));
$image  = Bee::mastheadImage($params);
$center = $styleconfig->get('align') === 'center';
$class  = $image !== '' ? 'has-image size-' . $styleconfig->get('size', 'tall') : 'is-plain';
$theme  = preg_replace('/[^a-z0-9-]/', '', (string) $params->get('bee_theme', ''));
?>
<section class="br-masthead <?php echo $class, $center ? ' is-center text-center' : ''; ?>"<?php echo $theme ? ' data-bee-palette="' . $theme . '"' : ''; ?>>
    <?php if ($image !== '') : ?>
        <div class="br-section-media"><?php echo Bee::image($image, '', true); ?></div>
    <?php endif; ?>
    <div class="container br-masthead-content">
        <?php echo $on('breadcrumb') ? Bee::breadcrumbs($center ? 'justify-content-center' : '') : ''; ?>
        <?php if ($on('title')) : ?>
            <h1 class="<?php echo $on('wordmark', 0) ? 'visually-hidden' : 'br-masthead-title'; ?>"><?php echo Bee::text($title); ?></h1>
        <?php endif; ?>
        <?php if ($on('wordmark', 0)) : ?>
            <span class="br-wordmark" aria-hidden="true"><?php echo Bee::e($styleconfig->get('wordmark')); ?></span>
        <?php endif; ?>
        <?php if ($on('desc') && $desc !== '') : ?>
            <div class="<?php echo $on('wordmark', 0) ? 'br-wordmark-sub' : 'br-masthead-desc'; ?>"><?php echo $desc; ?></div>
        <?php endif; ?>
        <?php if ($on('buttons', 0)) : ?>
            <div class="br-buttons d-flex flex-wrap gap-3<?php echo $center ? ' justify-content-center' : ''; ?>"><?php echo Bee::buttons($params, $styleconfig); ?></div>
        <?php endif; ?>
    </div>
    <?php if ($on('scroll', 0)) : ?>
        <span class="br-scroll-line" aria-hidden="true"></span>
    <?php endif; ?>
</section>
