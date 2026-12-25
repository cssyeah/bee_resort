<?php

/**
 * Bee - main navigation. Override: templates/<tpl>/html/layouts/bee/nav.php
 *
 * $displayData: items (tree from Feature\Menu), variant (bar|stack), trigger (hover|click), bee (Renderer)
 *
 * A top level item with a mega menu (Navigation tab of the template style) opens a panel of rows / columns
 * (bar only); in the offcanvas (stack) its sub items are listed as usual.
 *
 * @var array $displayData
 */

\defined('_JEXEC') or die;

$variant = $displayData['variant'];
$trigger = $displayData['trigger'];
$bee     = $displayData['bee'];
$prefix  = 'bee-' . $variant . '-';
$e       = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$chevron = '<svg viewBox="0 0 16 16" width="12" height="12" aria-hidden="true"><path d="M4 6l4 4 4-4" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"/></svg>';

$renderItems = null;

// Panel of a mega menu: rows of columns, each column holding sub items, modules or a position.
$renderMega = static function (array $mega, int $level) use (&$renderItems, $e, $bee): string {
    $html = '';

    foreach ($mega['rows'] as $row) {
        $html .= '<div class="bee-mega-row">';

        foreach ($row['cols'] as $col) {
            $html .= '<div class="bee-mega-col' . ($col['class'] ? ' ' . $e($col['class']) : '') . '"'
                . ($col['span'] ? ' style="--bee-span:' . (int) $col['span'] . '"' : '') . '>';

            if ($col['title'] !== '') {
                $html .= '<p class="bee-mega-title">' . $e($col['title']) . '</p>';
            }

            foreach ($col['cells'] as $cell) {
                switch ($cell['type']) {
                    case 'items':
                        $html .= '<ul class="bee-nav-sub bee-mega-list">' . $renderItems($cell['items'], $level + 1) . '</ul>';
                        break;

                    case 'module':
                        $html .= '<div class="bee-mega-module">' . $bee->moduleById($cell['id']) . '</div>';
                        break;

                    case 'position':
                        $html .= '<div class="bee-mega-module">' . $bee->modules($cell['name']) . '</div>';
                        break;
                }
            }

            $html .= '</div>';
        }

        $html .= '</div>';
    }

    return $html;
};

$renderItems = static function (array $items, int $level) use (&$renderItems, $renderMega, $e, $prefix, $chevron, $variant): string {
    $html = '';

    foreach ($items as $item) {
        $mega    = $level === 1 && $variant === 'bar' ? ($item['mega'] ?? null) : null;
        $hasSub  = $item['children'] || $mega;
        $classes = ['bee-nav-item', 'item-' . $item['id']];

        if ($hasSub) {
            $classes[] = 'has-sub';
        }

        if ($item['active']) {
            $classes[] = 'is-active';
        }

        // Extra class of the item (Navigation tab), with or without a mega menu.
        if (!empty($item['extra'])) {
            $classes[] = $e($item['extra']);
        }

        if ($mega) {
            $classes[] = 'is-mega';
            $classes[] = 'is-mega-' . $mega['width'];

            // Centered panels are placed in the header, not under the item: they never leave the screen.
            if ($mega['align'] === 'center' && \in_array($mega['width'], ['auto', 'custom'], true)) {
                $classes[] = 'is-mega-center';
            }
        }

        // Sub items may have a description (menu item > Bee > Description): title and description stack
        $desc  = $level > 1 ? (string) ($item['desc'] ?? '') : '';
        $title = '<span class="bee-nav-text">' . $e($item['title']) . '</span>';
        $label = ($item['icon'] ? '<span class="bee-nav-icon ' . $e($item['icon']) . '" aria-hidden="true"></span>' : '')
            . ($desc !== '' ? '<span class="bee-nav-body">' . $title . '<span class="bee-nav-desc">' . $e($desc) . '</span></span>' : $title);

        if ($desc !== '') {
            $classes[] = 'has-desc';
        }

        $html .= '<li class="' . implode(' ', $classes) . '">';

        if ($item['url'] !== '') {
            $html .= '<a class="bee-nav-link ' . $e($item['class']) . '" href="' . $e($item['url']) . '"'
                . ($item['target'] ? ' target="_blank" rel="noopener noreferrer"' : '')
                . ($item['current'] ? ' aria-current="page"' : '') . '>' . $label . '</a>';
        } else {
            $html .= '<span class="bee-nav-link bee-nav-link-' . $e($item['type']) . ' ' . $e($item['class']) . '">' . $label . '</span>';
        }

        if ($hasSub) {
            $subId = $prefix . 'sub-' . $item['id'];

            $html .= '<button type="button" class="bee-nav-toggle" aria-expanded="false" aria-controls="' . $subId . '">'
                . '<span class="visually-hidden">' . $e($item['title']) . '</span>' . $chevron . '</button>';

            if ($mega) {
                $style = $mega['width'] === 'custom' && $mega['custom'] !== '' ? ' style="--bee-mega-width:' . $e($mega['custom']) . '"' : '';

                $html .= '<div class="bee-nav-drop bee-mega bee-mega-' . $e($mega['width']) . ' bee-mega-' . $e($mega['align']) . '" id="' . $subId . '"' . $style . '>'
                    . ($mega['width'] === 'full' ? '<div class="container">' . $renderMega($mega, $level) . '</div>' : $renderMega($mega, $level))
                    . '</div>';
            } else {
                $html .= '<div class="bee-nav-drop" id="' . $subId . '"><ul class="bee-nav-sub">' . $renderItems($item['children'], $level + 1) . '</ul></div>';
            }
        }

        $html .= '</li>';
    }

    return $html;
};
?>
<nav class="bee-nav bee-nav-<?php echo $e($variant); ?>" data-trigger="<?php echo $e($trigger); ?>" aria-label="<?php echo $e(\Joomla\CMS\Language\Text::_('PLG_SYSTEM_BEE_MAIN_NAVIGATION')); ?>">
    <ul class="bee-nav-list">
        <?php echo $renderItems($displayData['items'], 1); ?>
    </ul>
</nav>
