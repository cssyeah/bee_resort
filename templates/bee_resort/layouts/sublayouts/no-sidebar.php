<?php

/**
 * Sublayout: No sidebar
 *
 * Replaces the main body of the layout on the menu items it is assigned to (Layouts tab >
 * Layout per menu item > Sublayout): here the page content only, without sidebars.
 */

\defined('_JEXEC') or die;

/** @var \Joomla\Plugin\System\Bee\Template\Renderer $bee */
?>
<main id="bee-main" class="bee-section bee-section-main is-boxed">
    <div class="container">
        <?php echo $bee->block('breadcrumb'); ?>
        <div id="bee-content" class="bee-content" tabindex="-1">
            <?php echo $bee->component(); ?>
        </div>
    </div>
</main>
