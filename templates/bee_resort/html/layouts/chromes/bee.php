<?php

/**
 * Module chrome "bee": a light wrapper, title only when shown, no extra markup otherwise.
 * Module params used: moduleclass_sfx, module_tag, header_tag, header_class.
 */

\defined('_JEXEC') or die;

$module = $displayData['module'];
$params = $displayData['params'];

require_once JPATH_ROOT . '/templates/bee_resort/helper.php';

if ((string) $module->content === '' || !BeeResortHelper::isVisible($params)) {
    $module->content = '';   // an empty chrome alone keeps the content
    return;
}

$tag     = htmlspecialchars($params->get('module_tag', 'div'), ENT_QUOTES, 'UTF-8');
$hTag    = htmlspecialchars($params->get('header_tag', 'h3'), ENT_QUOTES, 'UTF-8');
$hClass  = htmlspecialchars($params->get('header_class', ''), ENT_QUOTES, 'UTF-8');
$sfx     = htmlspecialchars($params->get('moduleclass_sfx', ''), ENT_QUOTES, 'UTF-8');
$labelId = 'bee-mod-' . (int) $module->id;
$titled  = $module->showtitle && $module->title !== '';
?>
<<?php echo $tag; ?> class="bee-module bee-module-<?php echo $module->module; ?> <?php echo $sfx; ?>"<?php echo $titled && $tag !== 'div' ? ' aria-labelledby="' . $labelId . '"' : ''; ?>>
    <?php if ($titled) : ?>
        <<?php echo $hTag; ?> id="<?php echo $labelId; ?>" class="bee-module-title <?php echo $hClass; ?>"><?php echo $module->title; ?></<?php echo $hTag; ?>>
    <?php endif; ?>
    <div class="bee-module-body"><?php echo $module->content; ?></div>
</<?php echo $tag; ?>>
