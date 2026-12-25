<?php

/**
 * Block: Breadcrumb
 *
 * The "breadcrumbs" position, above the page content.
 */

\defined('_JEXEC') or die;

/** @var \Joomla\Plugin\System\Bee\Template\Renderer $bee */
?>
<?php if ($bee->has('breadcrumbs')) : ?>
<div id="bee-breadcrumbs" class="bee-breadcrumbs">
    <?php echo $bee->modules('breadcrumbs', 'none'); ?>
</div>
<?php endif; ?>
