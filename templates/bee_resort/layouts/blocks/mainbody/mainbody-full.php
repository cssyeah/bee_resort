<?php

/**
 * Block: Main body (full width)
 *
 * The page content (content-top, component, content-bottom) over the whole width: no container, no sidebar.
 */

\defined('_JEXEC') or die;

/** @var \Joomla\Plugin\System\Bee\Template\Renderer $bee */
?>
<main id="bee-main" class="bee-section bee-section-main is-boxed">
    <div class="container-fluid">
        <?php echo $bee->block('breadcrumb'); ?>
        <div class="row">
            <div id="bee-content" class="col-12 bee-content" tabindex="-1">
                <?php echo $bee->modules('content-top'); ?>
                <?php echo $bee->component(); ?>
                <?php echo $bee->modules('content-bottom'); ?>
            </div>
        </div>
    </div>
</main>
