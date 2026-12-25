<?php

/**
 * Block: Head
 *
 * Inside <head>: the "After <head>" code, Joomla's metas, styles and scripts, then the "Before </head>" code
 * (Advanced Settings > Custom code).
 */

\defined('_JEXEC') or die;

/** @var \Joomla\Plugin\System\Bee\Template\Renderer $bee */
?>
<?php echo $bee->code('head_start'); ?>
<jdoc:include type="metas" />
<jdoc:include type="styles" />
<jdoc:include type="scripts" />
<?php echo $bee->code('head'); ?>
