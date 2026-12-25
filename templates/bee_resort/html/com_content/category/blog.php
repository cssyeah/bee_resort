<?php

/**
 * Category blog (journal): leading article as a wide row, sub categories as filter links, cards, pagination.
 * Numbers of articles and what is shown: menu item, tabs Blog Layout and Options.
 */

use BeeResortHelper as Bee;
use Joomla\CMS\Categories\Categories;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\Component\Content\Site\Helper\RouteHelper;

\defined('_JEXEC') or die;

require_once JPATH_ROOT . '/templates/bee_resort/helper.php';

/** @var \Joomla\Component\Content\Site\View\Category\HtmlView $this */
Bee::$sections = true;

$leading = $this->lead_items ?: [];
$intro   = array_merge($this->intro_items ?: [], $this->link_items ?: []);
$first   = (int) $this->pagination->pagesCurrent <= 1;

// The wide row only opens the first page.
if (!$first) {
    $intro   = array_merge($leading, $intro);
    $leading = [];
}

$meta = implode(', ', array_filter([
    $this->params->get('show_category', 1) ? 'category' : '',
    $this->params->get('show_publish_date', 1) ? 'date' : '',
]));
$options = [
    'show_image' => 1, 'show_title' => 1, 'show_meta' => 1, 'show_button' => (int) $this->params->get('show_readmore', 1),
    'show_text' => (int) $this->params->get('show_intro', 1), 'meta_position' => 'above', 'title_style' => 'regular', 'ratio' => '4x3',
];
$columns = (int) $this->params->get('num_columns', 3) ?: 3;

// Filter: the parent category ("All") and its sub categories.
$category = $this->category;
$parent   = $category->hasChildren() ? $category : $category->getParent();
$parent   = $parent && $parent->id !== 'root' && (int) $parent->id > 1 ? $parent : $category;
$children = array_filter($parent->getChildren() ?: [], static fn ($child) => $child->getNumItems(true) > 0);
?>
<div class="com-content-category-blog blog" itemscope itemtype="https://schema.org/Blog">
    <?php if ($leading) : ?>
        <div class="br-section pb-lg">
            <div class="container br-rows">
                <?php foreach ($leading as $i => $item) : ?>
                    <?php echo Bee::card(
                        Bee::articleCard($item, ['meta' => $meta . ', read-time', 'button' => Text::_('TPL_BEE_RESORT_READ_STORY')]),
                        ['style' => 'row', 'featured' => 1, 'eager' => $i === 0, 'reverse' => $i % 2 === 1, 'button_style' => 'btn-secondary', 'heading' => 'h2'] + $options
                    ); ?>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <div class="br-section pt-lg pb-lg" data-bee-palette="white" id="stories">
        <div class="container">
            <?php if ($children) : ?>
                <nav class="br-filter d-flex flex-wrap gap-2 mb-5" aria-label="<?php echo Bee::e($parent->title); ?>">
                    <?php foreach ([$parent, ...array_values($children)] as $i => $node) : ?>
                        <?php $current = (int) $node->id === (int) $category->id; ?>
                        <a class="br-filter-btn<?php echo $current ? ' is-active' : ''; ?>" href="<?php echo Route::_(RouteHelper::getCategoryRoute($node->id, $node->language)); ?>#stories"<?php echo $current ? ' aria-current="page"' : ''; ?>>
                            <?php echo Bee::e($i ? $node->title : Text::_('TPL_BEE_RESORT_ALL')); ?></a>
                    <?php endforeach; ?>
                </nav>
            <?php endif; ?>

            <?php if (!$leading && !$intro) : ?>
                <p><?php echo Text::_('COM_CONTENT_NO_ARTICLES'); ?></p>
            <?php endif; ?>

            <div class="row br-grid">
                <?php foreach ($intro as $item) : ?>
                    <div class="<?php echo Bee::columns($columns); ?>">
                        <?php echo Bee::card(Bee::articleCard($item, ['meta' => $meta, 'button' => Text::_('TPL_BEE_RESORT_READ')]), $options); ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if ($this->pagination->pagesTotal > 1 && $this->params->get('show_pagination', 2)) : ?>
                <div class="br-pagination"><?php echo $this->pagination->getPagesLinks(); ?></div>
            <?php endif; ?>
        </div>
    </div>
</div>
