<?php

/**
 * Block: Main body (no sidebar)
 *
 * The page content only (content-top, component, content-bottom), in the container.
 */

\defined('_JEXEC') or die;

/** @var \Joomla\Plugin\System\Bee\Template\Renderer $bee */
?>
<main id="bee-main" class="bee-section bee-section-main is-boxed">
    <div class="container">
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
