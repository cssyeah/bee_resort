<?php

/**
 * Block: Main body
 * Wireframe: mainbody/mainbody-two-sidebar
 *
 * The page content, with the sidebars that have modules: one of the blocks of blocks/mainbody/
 *   mainbody-two-sidebar   sidebar-start + content + sidebar-end
 *   mainbody-sidebar-left  sidebar-start + content
 *   mainbody-sidebar-right content + sidebar-end
 *   mainbody-no-sidebar    content only
 *   mainbody-sections      content only, the view draws its own sections
 */

\defined('_JEXEC') or die;

/** @var \Joomla\Plugin\System\Bee\Template\Renderer $bee */

$start = $bee->has('sidebar-start');
$end   = $bee->has('sidebar-end');

require_once JPATH_ROOT . '/templates/bee_resort/helper.php';

$variant = match (true) {
    // Blog, room, story: the view draws full width sections itself.
    BeeResortHelper::$sections && !$start && !$end => 'sections',
    $start && $end => 'two-sidebar',
    $start         => 'sidebar-left',
    $end           => 'sidebar-right',
    default        => 'no-sidebar',
};
?>
<?php echo $bee->block('mainbody/mainbody-' . $variant); ?>
