<?php

/**
 * Article. The custom fields assigned to its category choose the page:
 *   "price"       default_booking.php: room, experience, offer (photos, amenities, FAQ, booking box)
 *   "read-time"   default_story.php: journal
 *   otherwise     the article view of Joomla
 */

\defined('_JEXEC') or die;

require_once JPATH_ROOT . '/templates/bee_resort/helper.php';

/** @var \Joomla\Component\Content\Site\View\Article\HtmlView $this */
$fields = BeeResortHelper::fields($this->item);
$page   = match (true) {
    !BeeResortHelper::isDetail()              => '',
    \array_key_exists('read-time', $fields)   => 'story',
    \array_key_exists('price', $fields)       => 'booking',
    default                                   => '',
};

if ($page === '') {
    require JPATH_SITE . '/components/com_content/tmpl/article/default.php';

    return;
}

BeeResortHelper::$sections = true;

echo $this->loadTemplate($page);
