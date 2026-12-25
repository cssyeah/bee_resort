<?php

/**
 * Block: Main body (left sidebar)
 *
 * sidebar-start, then the page content (content-top, component, content-bottom).
 */

\defined('_JEXEC') or die;

/** @var \Joomla\Plugin\System\Bee\Template\Renderer $bee */
?>
<main id="bee-main" class="bee-section bee-section-main is-boxed">
    <div class="container">
        <?php echo $bee->block('breadcrumb'); ?>
        <div class="row bee-gutter">
            <div id="bee-content" class="col-12 col-lg-9 bee-content" tabindex="-1">
                <?php echo $bee->modules('content-top'); ?>
                <?php echo $bee->component(); ?>
                <?php echo $bee->modules('content-bottom'); ?>
            </div>
            <aside class="col-12 col-lg-3 order-lg-first bee-sidebar bee-sidebar-start"><?php echo $bee->modules('sidebar-start'); ?></aside>
        </div>
    </div>
</main>
