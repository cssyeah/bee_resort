<?php

/**
 * Module chrome "section": positions hero, section-top, section-bottom (full width, stacked sections).
 * A Bee Flex Layout module draws its own section. Any other module gets one: theme, spacing, container, title.
 */

\defined('_JEXEC') or die;

require_once JPATH_ROOT . '/templates/bee_resort/helper.php';

$module = $displayData['module'];
$params = $displayData['params'];

if (trim((string) $module->content) === '' || !BeeResortHelper::isVisible($params)) {
    $module->content = '';   // an empty chrome alone keeps the content
    return;
}

if ($module->module === 'mod_bee_flex_layout') {
    echo $module->content;

    return;
}

echo BeeResortHelper::open($module, $params, 'module');

if ($module->showtitle) : ?>
    <h2 class="br-label mb-4"><?php echo BeeResortHelper::e($module->title); ?></h2>
<?php endif;

echo $module->content;
echo BeeResortHelper::close();
