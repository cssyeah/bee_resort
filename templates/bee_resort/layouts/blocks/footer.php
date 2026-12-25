<?php

/**
 * Block: Footer
 *
 * Row 1: logo and tagline (footer-brand), newsletter (footer-news).
 * Row 2: bottom-1 ... bottom-4, the columns that have modules.
 * Row 3: footer-start (the copyright when empty) and footer-end.
 */

use Joomla\CMS\Factory;

\defined('_JEXEC') or die;

/** @var \Joomla\Plugin\System\Bee\Template\Renderer $bee */
?>
<footer id="bee-footer" class="bee-section bee-section-footer bee-footer">
    <div class="container">
        <?php if ($bee->has('footer-brand', 'footer-news')) : ?>
        <div class="row bee-footer-top">
            <div class="col-12 col-lg-6 bee-footer-brand">
                <?php echo $bee->logo(); ?>
                <?php echo $bee->modules('footer-brand', 'none'); ?>
            </div>
            <div class="col-12 col-lg-6"><?php echo $bee->modules('footer-news', 'none'); ?></div>
        </div>
        <?php endif; ?>

        <?php if ($bee->has('bottom-1', 'bottom-2', 'bottom-3', 'bottom-4')) : ?>
        <div class="row bee-footer-columns">
            <?php if ($bee->has('bottom-1')) : ?><div class="col-12 col-md-6 col-lg"><?php echo $bee->modules('bottom-1'); ?></div><?php endif; ?>
            <?php if ($bee->has('bottom-2')) : ?><div class="col-12 col-md-6 col-lg"><?php echo $bee->modules('bottom-2'); ?></div><?php endif; ?>
            <?php if ($bee->has('bottom-3')) : ?><div class="col-12 col-md-6 col-lg"><?php echo $bee->modules('bottom-3'); ?></div><?php endif; ?>
            <?php if ($bee->has('bottom-4')) : ?><div class="col-12 col-md-6 col-lg"><?php echo $bee->modules('bottom-4'); ?></div><?php endif; ?>
        </div>
        <?php endif; ?>

        <div class="row align-items-center g-3 bee-footer-bar">
            <div class="col-md bee-footer-start">
                <?php if ($bee->has('footer-start')) : ?>
                    <?php echo $bee->modules('footer-start', 'none'); ?>
                <?php else : ?>
                    <p class="m-0">&copy; <?php echo date('Y'); ?> <?php echo $bee->e(Factory::getApplication()->get('sitename')); ?></p>
                <?php endif; ?>
            </div>
            <div class="col-md-auto bee-footer-end"><?php echo $bee->modules('footer-end', 'none'); ?></div>
        </div>
    </div>
</footer>
