<?php

/**
 * Article page of the journal: centered title, cover, text, tags, share links, author.
 * Custom fields: read-time, author-photo, author-bio.
 */

use BeeResortHelper as Bee;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use Joomla\Component\Content\Site\Helper\RouteHelper;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/** @var \Joomla\Component\Content\Site\View\Article\HtmlView $this */
$item   = $this->item;
$fields = Bee::fields($item);
$params = $item->params;
$images = new Registry($item->images);
$cover  = $images->get('image_fulltext') ?: $images->get('image_intro');
$author = $item->created_by_alias ?: $item->author;
$photo  = \is_array($fields['author-photo'] ?? null) ? ($fields['author-photo']['imagefile'] ?? '') : '';
$url    = Uri::getInstance()->toString(['scheme', 'host', 'port']) . Route::_(RouteHelper::getArticleRoute($item->slug, $item->catid, $item->language));
$share  = [
    'Facebook' => 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode($url),
    'X'        => 'https://x.com/intent/post?url=' . rawurlencode($url) . '&text=' . rawurlencode($item->title),
    'Email'    => 'mailto:?subject=' . rawurlencode($item->title) . '&body=' . rawurlencode($url),
];
?>
<article class="br-story">
    <div class="br-section">
        <div class="container">
            <header class="br-story-head">
                <?php echo Bee::breadcrumbs('justify-content-center'); ?>
                <h1><?php echo $this->escape($item->title); ?></h1>
                <div class="br-story-meta d-flex flex-wrap justify-content-center gap-4">
                    <?php if ($params->get('show_author', 1) && $author) : ?>
                        <span><?php echo Text::sprintf('TPL_BEE_RESORT_BY', $this->escape($author)); ?></span>
                    <?php endif; ?>
                    <?php if ($params->get('show_publish_date', 1)) : ?>
                        <time datetime="<?php echo HTMLHelper::_('date', $item->publish_up, 'c'); ?>"><?php echo HTMLHelper::_('date', $item->publish_up, 'd M Y'); ?></time>
                    <?php endif; ?>
                    <?php if (!empty($fields['read-time'])) : ?>
                        <span><?php echo Bee::e($fields['read-time']); ?></span>
                    <?php endif; ?>
                </div>
                <?php if ($params->get('access-edit')) : ?>
                    <?php echo LayoutHelper::render('joomla.content.icons', ['params' => $params, 'item' => $item]); ?>
                <?php endif; ?>
                <?php echo $item->event->afterDisplayTitle; ?>
            </header>
        </div>
        <?php if ($cover) : ?>
            <figure class="br-story-cover m-0"><?php echo Bee::image($cover, $images->get('image_fulltext_alt') ?: $images->get('image_intro_alt'), true); ?></figure>
        <?php endif; ?>
    </div>

    <div class="br-section pt-lg pb-lg">
        <div class="container">
            <div class="br-story-body">
                <?php echo $item->event->beforeDisplayContent; ?>
                <div class="br-prose"><?php echo $item->text; ?></div>

                <div class="br-story-share d-flex flex-wrap align-items-center justify-content-between gap-3">
                    <?php echo $params->get('show_tags', 1) && !empty($item->tags->itemTags) ? LayoutHelper::render('joomla.content.tags', $item->tags->itemTags) : ''; ?>
                    <div class="d-flex flex-wrap gap-3">
                        <span><?php echo Text::_('TPL_BEE_RESORT_SHARE'); ?></span>
                        <?php foreach ($share as $name => $link) : ?>
                            <a href="<?php echo Bee::e($link); ?>"<?php echo $name === 'Email' ? '' : ' target="_blank" rel="noopener nofollow"'; ?>><?php echo $name; ?></a>
                        <?php endforeach; ?>
                    </div>
                </div>

                <?php if (!empty($fields['author-bio'])) : ?>
                    <aside class="br-author d-flex flex-column flex-md-row align-items-md-center gap-4">
                        <?php echo $photo ? Bee::image($photo, $author, false, 'flex-shrink-0') : ''; ?>
                        <div>
                            <span class="br-label"><?php echo $this->escape($author); ?></span>
                            <p><?php echo Bee::text($fields['author-bio']); ?></p>
                        </div>
                    </aside>
                <?php endif; ?>
                <?php echo $item->event->afterDisplayContent; ?>
            </div>
        </div>
    </div>
</article>
