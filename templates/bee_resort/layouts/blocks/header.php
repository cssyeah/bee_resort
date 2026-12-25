<?php

/**
 * Block: Header
 *
 * Topbar (topbar-start, topbar-end), then the header: logo, main menu (mainmenu), header-end,
 * light / dark switch and the offcanvas button.
 */

\defined('_JEXEC') or die;

/** @var \Joomla\Plugin\System\Bee\Template\Renderer $bee */
?>
<?php if ($bee->has('topbar-start', 'topbar-end')) : ?>
<div id="bee-topbar" class="bee-section bee-section-topbar bee-bar">
    <div class="container">
        <div class="row align-items-center bee-bar-inner">
            <div class="col bee-bar-start"><?php echo $bee->modules('topbar-start', 'none'); ?></div>
            <div class="col-auto bee-bar-end"><?php echo $bee->modules('topbar-end', 'none'); ?></div>
        </div>
    </div>
</div>
<?php endif; ?>

<header id="bee-header" class="bee-section bee-section-header bee-header">
    <div class="container-fluid">
        <div class="row align-items-center flex-nowrap bee-header-inner">
            <div class="col-auto bee-header-brand"><?php echo $bee->block('logo'); ?></div>
            <div class="col bee-header-nav"><?php echo $bee->menu('bar'); ?></div>
            <div class="col-auto bee-header-end">
                <?php echo $bee->modules('header-end', 'none'); ?>
                <?php echo $bee->schemeToggle(); ?>
                <?php echo $bee->offcanvasToggle(); ?>
            </div>
        </div>
    </div>
</header>
