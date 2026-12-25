<?php

/**
 * Block: Main body (sections)
 *
 * The page content without container: it brings its own full width sections (blog, room, story).
 */

\defined('_JEXEC') or die;

/** @var \Joomla\Plugin\System\Bee\Template\Renderer $bee */
?>
<main id="bee-main" class="bee-section bee-section-main">
    <div class="container br-messages"><jdoc:include type="message" /></div>
    <div id="bee-content" tabindex="-1">
        <?php echo $bee->modules('content-top', 'section'); ?>
        <jdoc:include type="component" />
        <?php echo $bee->modules('content-bottom', 'section'); ?>
    </div>
</main>
