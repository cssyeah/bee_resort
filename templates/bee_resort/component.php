<?php

/**
 * Bee Resort - tmpl=component (print, modals, iframes).
 */

\defined('_JEXEC') or die;

/** @var Joomla\CMS\Document\HtmlDocument $this */

// Template CSS, the style's CSS and fonts, Custom CSS, light / dark (as on the other pages): static.php.
$page = (require __DIR__ . '/static.php')($this);

?>
<!DOCTYPE html>
<html <?php echo $page['attrs']; ?>>
<head>
    <jdoc:include type="metas" />
    <?php echo $page['head']; ?>
    <jdoc:include type="styles" />
    <jdoc:include type="scripts" />
</head>
<body class="bee-component">
    <jdoc:include type="message" />
    <jdoc:include type="component" />
</body>
</html>
