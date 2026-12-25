<?php

/**
 * Article page of a room, an experience or an offer. Content: the article (text, images) and its custom fields.
 * Any single value field of the group "Details" is a line of the booking box: add your own in Content > Fields.
 */

use BeeResortHelper as Bee;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\Component\Fields\Administrator\Helper\FieldsHelper;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/** @var \Joomla\Component\Content\Site\View\Article\HtmlView $this */
$fields = Bee::fields($this->item);
$images = new Registry($this->item->images);
$photos = [[$images->get('image_fulltext') ?: $images->get('image_intro'), $images->get('image_fulltext_alt') ?: ($images->get('image_intro_alt') ?: $this->item->title)]];

foreach ($fields['gallery'] ?? [] as $row) {
    $photo    = $row['gallery-image'] ?? '';
    $photo    = \is_string($photo) ? (json_decode($photo, true) ?: ['imagefile' => $photo]) : (array) $photo;
    $photos[] = [$photo['imagefile'] ?? '', $photo['alt_text'] ?? ''];
}

$photos = array_values(array_filter($photos, static fn ($photo) => (string) $photo[0] !== ''));
$specs  = [];

foreach (FieldsHelper::getFields('com_content.article', $this->item) as $field) {
    if ($field->group_title === 'Details' && \is_scalar($fields[$field->name] ?? null) && trim((string) $fields[$field->name]) !== '') {
        $specs[$field->label] = $fields[$field->name];
    }
}

$faq = array_filter(array_map(static fn ($row) => [$row['faq-question'] ?? '', $row['faq-answer'] ?? ''], $fields['faq'] ?? []), static fn ($row) => $row[0] !== '');
?>
<div class="br-section br-booking-page">
    <div class="container">
        <header class="br-article-head">
            <?php echo Bee::breadcrumbs(); ?>
            <h1><?php echo $this->escape($this->item->title); ?></h1>
            <?php if ($this->item->params->get('access-edit')) : ?>
                <?php echo LayoutHelper::render('joomla.content.icons', ['params' => $this->item->params, 'item' => $this->item]); ?>
            <?php endif; ?>
        </header>
        <?php echo $this->item->event->afterDisplayTitle; ?>

        <?php if ($photos) : ?>
            <div class="br-room-gallery<?php echo \count($photos) < 2 ? ' is-single' : ''; ?>">
                <?php foreach ($photos as $i => [$photo, $alt]) : ?>
                    <?php echo Bee::zoom($photo, $alt, $i === 0); ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="br-section pt-lg pb-lg">
    <div class="container">
        <div class="row br-split">
            <div class="col-12 col-lg-8">
                <?php echo $this->item->event->beforeDisplayContent; ?>
                <div class="br-text has-lead" data-reveal><?php echo $this->item->text; ?></div>

                <?php if ($amenities = Bee::lines($fields['amenities'] ?? '')) : ?>
                    <hr class="br-divider">
                    <h2 class="br-label mb-4"><?php echo Text::_('TPL_BEE_RESORT_AMENITIES'); ?></h2>
                    <ul class="row br-amenities" data-reveal>
                        <?php foreach ($amenities as $amenity) : ?>
                            <li class="col-12 col-md-6"><?php echo Bee::e($amenity); ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>

                <?php if ($faq) : ?>
                    <hr class="br-divider">
                    <h2 class="br-label mb-4"><?php echo Text::_('TPL_BEE_RESORT_FAQ'); ?></h2>
                    <?php echo Bee::accordion($faq, 'faq-article'); ?>
                <?php endif; ?>
                <?php echo $this->item->event->afterDisplayContent; ?>
            </div>

            <div class="col-12 col-lg-4">
                <aside class="br-booking br-sticky" id="book">
                    <?php if (!empty($fields['price'])) : ?>
                        <div class="br-booking-price">
                            <?php echo Bee::e($fields['price-prefix'] ?? ''); ?>
                            <strong><?php echo Bee::e($fields['price']); ?></strong>
                            <?php echo Bee::e(($fields['price-note'] ?? '') ?: ($fields['price-suffix'] ?? '')); ?>
                        </div>
                    <?php endif; ?>
                    <?php if ($specs) : ?>
                        <dl class="br-booking-specs">
                            <?php foreach ($specs as $label => $value) : ?>
                                <div><dt><?php echo Bee::e(Text::_($label)); ?></dt><dd><?php echo Bee::e($value); ?></dd></div>
                            <?php endforeach; ?>
                        </dl>
                    <?php endif; ?>
                    <?php echo Bee::button(($fields['book-label'] ?? '') ?: Text::_('TPL_BEE_RESORT_BOOK'), $fields['book-url'] ?? '', 'btn-primary', 'w-100'); ?>
                    <?php if (!empty($fields['book-note'])) : ?>
                        <p class="br-booking-note"><?php echo Bee::text($fields['book-note']); ?></p>
                    <?php endif; ?>
                </aside>
            </div>
        </div>
    </div>
</div>
