<?php

/**
 * Layout: Component only
 *
 * The page content alone: no header, no footer, no module, for pages assigned to it (Layouts tab).
 * Print, modals and iframes (tmpl=component) use component.php.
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

/** @var \Joomla\Plugin\System\Bee\Template\Renderer $bee */
?>
<!DOCTYPE html>
<html <?php echo $bee->htmlAttrs(); ?>>
<head>
    <?php echo $bee->block('head'); ?>
</head>
<body class="<?php echo $bee->bodyClass(); ?>">
    <?php echo $bee->code('body_start'); ?>
    <?php echo $bee->skipLink(); ?>

    <div id="top" class="bee-page">
        <main id="bee-main" class="bee-section bee-section-main is-boxed">
            <div class="container">
                <div id="bee-content" class="bee-content" tabindex="-1">
                    <?php echo $bee->component(); ?>
                </div>
            </div>
        </main>
    </div>

    <?php echo $bee->offcanvas(); ?>
    <?php echo $bee->backToTop(); ?>
    <jdoc:include type="modules" name="debug" style="none" />
    <?php echo $bee->code('body_end'); ?>
</body>
</html>
