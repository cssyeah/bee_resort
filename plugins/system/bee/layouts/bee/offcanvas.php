<?php

/**
 * Bee - offcanvas (native <dialog>, no Bootstrap JS). Override: templates/<tpl>/html/layouts/bee/offcanvas.php
 *
 * Classes: bee-offcanvas-left|right (side), bee-offcanvas-overlay|push|reveal (effect),
 * bee-offcanvas-sub-accordion|drilldown|open (sub menus). Head: logo (Site Settings > Logo) and close button.
 * Positions, top to bottom: off-canvas-top, the menu,
 * off-canvas, off-canvas-bot (kept at the bottom of the panel).
 *
 * @var array $displayData
 */

use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

$e = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
<dialog id="bee-offcanvas" class="bee-offcanvas bee-offcanvas-<?php echo $e($displayData['side']); ?> bee-offcanvas-<?php echo $e($displayData['effect']); ?> bee-offcanvas-sub-<?php echo $e($displayData['submenu']); ?>" data-effect="<?php echo $e($displayData['effect']); ?>" data-back="<?php echo $e(Text::_('PLG_SYSTEM_BEE_BACK')); ?>" aria-label="<?php echo $e(Text::_('PLG_SYSTEM_BEE_MENU')); ?>">
    <div class="bee-offcanvas-head">
        <?php echo $displayData['logo'] ?? ''; ?>
        <?php // autofocus: the dialog focuses the close button, not the logo link. ?>
        <button type="button" class="bee-icon-btn" data-bee-offcanvas-close autofocus aria-label="<?php echo $e(Text::_('JCLOSE')); ?>">
            <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"/></svg>
        </button>
    </div>
    <div class="bee-offcanvas-body">
        <?php if ($displayData['top']) : ?>
        <div class="bee-offcanvas-top"><?php echo $displayData['top']; ?></div>
        <?php endif; ?>
        <?php echo $displayData['menu']; ?>
        <?php echo $displayData['modules']; ?>
    </div>
    <?php if ($displayData['bottom']) : ?>
    <div class="bee-offcanvas-bot"><?php echo $displayData['bottom']; ?></div>
    <?php endif; ?>
</dialog>
