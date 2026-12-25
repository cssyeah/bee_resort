<?php

/**
 * Layout: Landing page (sections only)
 *
 * The page of the menu item is built with modules: masthead (hero), section-top, section-bottom. Its own content
 * (the article, the category list) is not shown. Articles opened from it (a room, an offer) are shown as usual.
 *
 * A layout is the whole page, as in Bee 1. Build it with:
 *   $bee->block('name')          layouts/blocks/<name>.php: head, header, mainbody, footer...
 *   $bee->sublayout()            the sublayout of the menu item (layouts/sublayouts/), '' when none
 *   $bee->modules('position')    the modules of a position, in your own markup (Bootstrap classes welcome)
 *   $bee->has('position', ...)   true when one of the positions has modules
 *   $bee->component()            the page content
 *
 * @package     Bee Resort
 * @license     GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

require_once JPATH_ROOT . '/templates/bee_resort/helper.php';

/** @var \Joomla\Plugin\System\Bee\Template\Renderer $bee */
?>
<!DOCTYPE html>
<html <?php echo $bee->htmlAttrs(); ?>>
<head>
    <?php echo $bee->block('head'); ?>
</head>
<body class="<?php echo $bee->bodyClass(), BeeResortHelper::top() === 'image' ? ' header-light' : ' header-solid'; ?>">
    <?php echo $bee->code('body_start'); ?>
    <?php echo $bee->skipLink(); ?>

    <div id="top" class="bee-page">
        <?php echo $bee->block('header'); ?>

        <?php if ($bee->has('hero')) : ?>
        <div id="hero"><?php echo $bee->modules('hero', 'section'); ?></div>
        <?php endif; ?>

        <?php if ($bee->has('section-top')) : ?>
        <div id="section-top"><?php echo $bee->modules('section-top', 'section'); ?></div>
        <?php endif; ?>

        <?php if (BeeResortHelper::isMenuPage()) : ?>
        <div class="container br-messages"><jdoc:include type="message" /></div>
        <?php else : ?>
        <?php echo $bee->sublayout() ?: $bee->block('mainbody'); ?>
        <?php endif; ?>

        <?php if ($bee->has('section-bottom')) : ?>
        <div id="section-bottom"><?php echo $bee->modules('section-bottom', 'section'); ?></div>
        <?php endif; ?>

        <?php echo $bee->block('footer'); ?>
    </div>

    <?php echo $bee->offcanvas(); ?>
    <?php echo $bee->backToTop(); ?>
    <jdoc:include type="modules" name="debug" style="none" />
    <?php echo $bee->code('body_end'); ?>
</body>
</html>
