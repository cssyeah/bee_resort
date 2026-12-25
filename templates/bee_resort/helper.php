<?php

/**
 * @package     Bee Resort
 * @license     GNU General Public License version 2 or later
 *
 * Shared by the flex layouts (flexlayout/), the overrides (html/) and the page layouts (layouts/):
 * section wrapper, section heading, cards, buttons, images, articles with their custom fields.
 *
 *     require_once JPATH_ROOT . '/templates/bee_resort/helper.php';
 */

use Joomla\CMS\Factory;
use Joomla\CMS\Helper\ModuleHelper;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use Joomla\Component\Contact\Site\Helper\RouteHelper as ContactRoute;
use Joomla\Component\Content\Site\Helper\RouteHelper;
use Joomla\Component\Fields\Administrator\Helper\FieldsHelper;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

if (class_exists('BeeResortHelper', false)) {
    return;
}

final class BeeResortHelper
{
    /** Set by an override that draws full width sections itself (blocks/mainbody.php then adds no container). */
    public static bool $sections = false;

    /* ------------------------------------------------------------------ */
    /*  Small helpers                                                      */
    /* ------------------------------------------------------------------ */

    public static function e($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }

    /** Plain text typed by the user: escaped, line breaks (or <br>) kept. */
    public static function text($value): string
    {
        $value = preg_replace('#<br\s*/?>\r?\n?#i', "\n", (string) $value);

        return nl2br(self::e(html_entity_decode($value, ENT_QUOTES, 'UTF-8')), false);
    }

    /** As text(), emails and phone numbers become links. */
    public static function contactText($value): string
    {
        $html = self::text($value);
        $html = preg_replace('/[\w.+-]+@[\w-]+(?:\.[\w-]+)+/', '<a href="mailto:$0">$0</a>', $html);

        return preg_replace_callback('/\+\d[\d ().-]{6,}\d/', static fn ($m) => '<a href="tel:' . preg_replace('/[^+\d]/', '', $m[0]) . '">' . $m[0] . '</a>', $html);
    }

    /** "a | b" or one value per line => ['a', 'b'] */
    public static function lines($value): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\s*(?:\||\r?\n)\s*/', (string) $value)), 'strlen'));
    }

    /** Rows of a subform field, as Registry objects. */
    public static function items(Registry $config, string $name = 'items'): array
    {
        $rows = $config->get($name, []);
        $rows = \is_string($rows) ? json_decode($rows, true) : $rows;

        return array_map(static fn ($row) => new Registry($row), array_values((array) $rows));
    }

    /** A site link ("index.php?Itemid=101#anchor") is routed; "#anchor", mailto:, tel: and full URLs are kept. */
    public static function url($url): string
    {
        $url = trim((string) $url);

        if (preg_match('#^\s*(javascript|data|vbscript):#i', $url)) {
            return '';
        }

        return str_starts_with($url, 'index.php') ? Route::_($url, false) : $url;
    }

    /**
     * Button: a Bootstrap .btn, or a text link with an arrow when the type is "btn-link".
     */
    public static function button($label, $url, $type = 'btn-secondary', string $class = ''): string
    {
        $url = self::url($url);

        if (trim((string) $label) === '' || $url === '') {
            return '';
        }

        $type  = $type ?: 'btn-secondary';
        $css   = $type === 'btn-link' ? 'br-link' : 'btn ' . $type;
        $blank = preg_match('#^(https?:)?//#', $url) && !str_starts_with($url, Uri::root()) ? ' target="_blank" rel="noopener"' : '';

        return '<a class="' . self::e(trim($css . ' ' . $class)) . '" href="' . self::e($url) . '"' . $blank . '>' . self::e($label) . '</a>';
    }

    public static function imageUrl($value): string
    {
        $url = trim((string) $value) === '' ? '' : (string) HTMLHelper::_('cleanImageURL', (string) $value)->url;

        if ($url === '' || preg_match('#^(https?:)?//#', $url)) {
            return $url;
        }

        return Uri::root(true) . '/' . ltrim($url, '/');
    }

    /** <img> of a media field value. $eager: above the fold (loaded at once, high priority). */
    public static function image($value, $alt = '', bool $eager = false, string $class = ''): string
    {
        $url = self::imageUrl($value);

        if ($url === '') {
            return '';
        }

        $size = HTMLHelper::_('cleanImageURL', (string) $value)->attributes ?? [];
        $dims = !empty($size['width']) && !empty($size['height'])
            ? ' width="' . (int) $size['width'] . '" height="' . (int) $size['height'] . '"' : '';

        return '<img src="' . self::e($url) . '" alt="' . self::e($alt) . '"' . $dims . ($class ? ' class="' . self::e($class) . '"' : '')
            . ($eager ? ' fetchpriority="high"' : ' loading="lazy"') . ' decoding="async">';
    }

    /** Line icons of the info list, 32 x 32. */
    public const ICONS = [
        'wave'  => '<path d="M2 12c3 0 3-3 6-3s3 3 6 3 3-3 6-3 3 3 6 3 3-3 4-3M2 19c3 0 3-3 6-3s3 3 6 3 3-3 6-3 3 3 6 3 3-3 4-3M2 26c3 0 3-3 6-3s3 3 6 3 3-3 6-3 3 3 6 3 3-3 4-3"/>',
        'sun'   => '<circle cx="16" cy="16" r="6"/><path d="M16 2v5M16 25v5M2 16h5M25 16h5M6 6l3.5 3.5M22.5 22.5L26 26M6 26l3.5-3.5M22.5 9.5L26 6"/>',
        'leaf'  => '<path d="M6 26C6 12 14 5 27 5c0 13-7 21-21 21zM6 26l12-12"/>',
        'spa'   => '<path d="M16 6c3 4 3 9 0 13-3-4-3-9 0-13zM16 19c-4-5-9-6-12-5 1 6 6 10 12 10s11-4 12-10c-3-1-8 0-12 5z"/>',
        'dish'  => '<path d="M4 22h24M6 22a10 10 0 0 1 20 0M16 12v-2M3 26h26"/>',
        'glass' => '<path d="M9 4h14l-7 12zM16 16v11M11 28h10"/>',
        'boat'  => '<path d="M4 21h24l-3 6H7zM16 4v17M16 5l9 12h-9"/>',
        'yoga'  => '<circle cx="16" cy="6" r="3"/><path d="M16 10v9M8 14l8 3 8-3M6 26c3-3 7-4 10-4s7 1 10 4"/>',
        'bed'   => '<path d="M3 24V8M3 18h26v6M29 18v-4a3 3 0 0 0-3-3H14v7M7 15a2 2 0 1 0 0-.1"/>',
        'wifi'  => '<path d="M3 12a19 19 0 0 1 26 0M7 17a13 13 0 0 1 18 0M11 22a7 7 0 0 1 10 0"/><circle cx="16" cy="26" r="1"/>',
        'car'   => '<path d="M4 20l3-8h18l3 8v6H4zM4 20h24"/><circle cx="9" cy="23" r="1.5"/><circle cx="23" cy="23" r="1.5"/>',
        'heart' => '<path d="M16 27S4 20 4 11a6 6 0 0 1 12-1 6 6 0 0 1 12 1c0 9-12 16-12 16z"/>',
    ];

    /** An icon of ICONS, or a Font Awesome class ("fa-solid fa-star"). */
    public static function icon($name): string
    {
        $name = trim((string) $name);

        if (isset(self::ICONS[$name])) {
            return '<svg class="br-icon" viewBox="0 0 32 32" aria-hidden="true">' . self::ICONS[$name] . '</svg>';
        }

        return $name === '' ? '' : '<span class="br-icon ' . self::e(preg_replace('/[^\w\s-]/', '', $name)) . '" aria-hidden="true"></span>';
    }

    /* ------------------------------------------------------------------ */
    /*  Section wrapper and heading (every flex layout)                    */
    /* ------------------------------------------------------------------ */

    /**
     * <section> of a flex layout. Uses the "Extra Settings" of the module (background, text color, spacing,
     * container) and its "Section" tab (color theme, anchor).
     */
    public static function open(object $module, Registry $params, string $name, string $class = '', bool $container = true): string
    {
        $theme  = preg_replace('/[^a-z0-9-]/', '', (string) $params->get('bee_theme', ''));
        $anchor = preg_replace('/[^\w-]/', '', (string) $params->get('bee_anchor', '')) ?: 'section-' . (int) $module->id;
        $image  = self::imageUrl($params->get('mod_bg_image', ''));
        $css    = ['br-section', 'br-' . $name, self::spacing($params->get('mod_spacing_top', ''), 'pt'), self::spacing($params->get('mod_spacing_bot', ''), 'pb'), $class];
        $style  = '';

        foreach (
            [
                'mod_bg_color'         => ['background-color'],
                'mod_text_color'       => ['color', '--bee-body-color', '--bee-heading-color', '--bs-body-color', '--bs-heading-color'],
                'mod_link_color'       => ['--bs-link-color', '--br-link-color'],
                'mod_link_hover_color' => ['--bs-link-hover-color', '--br-link-hover-color'],
            ] as $param => $properties
        ) {
            $color = trim((string) $params->get($param, ''));

            if (preg_match('/^(#[0-9a-f]{3,8}|(rgb|hsl)a?\([\d\s.,%\/]+\))$/i', $color)) {
                foreach ($properties as $property) {
                    $style .= $property . ':' . $color . ';';
                }
            }
        }

        if ($image !== '') {
            $css[] = 'has-media';
        }

        if ($sfx = trim((string) $params->get('moduleclass_sfx', ''))) {
            $css[] = $sfx;
        }

        return '<section id="' . $anchor . '" class="' . self::e(implode(' ', array_filter($css))) . '"'
            . ($theme !== '' ? ' data-bee-palette="' . $theme . '"' : '')
            . ($style !== '' ? ' style="' . self::e($style) . '"' : '') . '>'
            . ($image !== '' ? '<div class="br-section-media">' . self::image($params->get('mod_bg_image')) . '</div>' : '')
            . ($container ? '<div class="' . ((string) $params->get('enable_container', '1') === '0' ? 'container-fluid' : 'container') . '">' : '');
    }

    public static function close(bool $container = true): string
    {
        return ($container ? '</div>' : '') . '</section>';
    }

    /** Spacing Top / Bottom of the module => a class of the Bee spacing scale (not set: large). */
    private static function spacing($value, string $side): string
    {
        $value = (string) $value;

        if ($value === 'no-spacing') {
            return $side . '-none';
        }

        return preg_match('/^p[tb]-(sm|md|lg|xl)$/', $value, $m) ? $side . '-' . $m[1] : $side . '-lg';
    }

    /**
     * Section heading: label (Sub Title), statement (Section Title), description, buttons.
     * $place: aside (narrow column), top (row, buttons at the end), center.
     */
    public static function heading(Registry $params, Registry $config, string $place = 'top'): string
    {
        $label     = trim((string) $params->get('mod_sub_heading', ''));
        $statement = trim((string) $params->get('mod_heading', ''));
        $desc      = trim((string) $params->get('mod_desc', ''));
        $buttons   = self::buttons($params, $config);

        if ($label . $statement . $desc . $buttons === '') {
            return '';
        }

        $align = ['center' => ' text-center', 'end' => ' text-end'][(string) $params->get('mod_heading_alignment', '')] ?? '';
        $html  = $label !== '' ? '<h2 class="br-label">' . self::text($label) . '</h2>' : '';
        $html .= $statement !== '' ? '<' . ($label !== '' ? 'p' : 'h2') . ' class="br-statement">' . self::text($statement) . '</' . ($label !== '' ? 'p' : 'h2') . '>' : '';
        $html .= $desc !== '' ? '<div class="br-desc">' . $desc . '</div>' : '';

        if ($place === 'top') {
            return '<div class="br-heading-row d-flex flex-column flex-md-row align-items-md-end justify-content-between gap-3 mb-5">'
                . '<div class="br-heading' . $align . '" data-reveal>' . $html . '</div>'
                . ($buttons !== '' ? '<div class="br-buttons d-flex flex-wrap align-items-center gap-3 flex-shrink-0">' . $buttons . '</div>' : '') . '</div>';
        }

        return '<div class="br-heading br-heading-' . $place . ($place === 'center' ? ' text-center' : $align) . '" data-reveal>' . $html
            . ($buttons !== '' ? '<div class="br-buttons d-flex flex-wrap align-items-center gap-3' . ($place === 'center' ? ' justify-content-center' : '') . '">' . $buttons . '</div>' : '') . '</div>';
    }

    /** Main button (Extra Settings > More Button) and the second button of the layout. */
    public static function buttons(Registry $params, Registry $config): string
    {
        return self::button($params->get('mod_btn_label', ''), $params->get('mod_btn_url', ''), $params->get('mod_btn_type', 'btn-secondary'))
            . self::button($config->get('btn2_label', ''), $config->get('btn2_url', ''), $config->get('btn2_type', 'btn-secondary'));
    }

    /**
     * Heading and content in Bootstrap columns: heading in a side column (aside), above (top) or hidden (none).
     */
    public static function layout(Registry $params, Registry $config, string $content): string
    {
        $place = (string) $config->get('heading_position', 'aside');

        if ($place === 'none') {
            return $content;
        }

        $heading = self::heading($params, $config, $place === 'aside' ? 'aside' : $place);

        if ($place !== 'aside' || $heading === '') {
            return $heading . $content;
        }

        return '<div class="row br-split"><div class="col-12 col-lg-3">'
            . '<div class="' . ($config->get('heading_sticky', 0) ? 'br-sticky' : '') . '">' . $heading . '</div></div>'
            . '<div class="col-12 col-lg-9">' . $content . '</div></div>';
    }

    /* ------------------------------------------------------------------ */
    /*  Cards (flex layout "cards", journal, related articles)             */
    /* ------------------------------------------------------------------ */

    /**
     * One card. $item: image, alt, tag, label, title, meta[], text, price_prefix, price, price_suffix, link, button, category.
     * $o: show_* switches (image, tag, label, title, meta, text, price, button), style (plain|boxed|row), reverse,
     *     ratio, title_style, meta_position (above|below), button_style, button2 (label), button2_url, featured, tag_name.
     */
    public static function card(array $item, array $o): string
    {
        $on    = static fn (string $part) => !empty($o['show_' . $part]);
        $link  = self::url($item['link'] ?? '');
        $style = $o['style'] ?? 'plain';
        $h     = $o['heading'] ?? 'h3';
        $media = '';

        if ($on('image') && ($image = self::image($item['image'] ?? '', $item['alt'] ?? '', !empty($o['eager']))) !== '') {
            $inner = $image . ($on('tag') && !empty($item['tag']) ? '<span class="br-card-tag">' . self::e($item['tag']) . '</span>' : '');
            $class = 'br-card-media br-ratio-' . ($o['ratio'] ?? '4x3');
            // The title has the same link: this one is skipped by keyboards and screen readers.
            $media = $link !== '' ? '<a class="' . $class . '" href="' . self::e($link) . '" tabindex="-1" aria-hidden="true">' . $inner . '</a>' : '<div class="' . $class . '">' . $inner . '</div>';
        }

        $meta = '';

        if ($on('meta') && !empty($item['meta'])) {
            $meta = '<div class="br-card-meta' . (($o['meta_position'] ?? 'below') === 'above' ? ' is-above' : '') . '">' . implode('', array_map(static fn ($m) => '<span>' . self::e($m) . '</span>', (array) $item['meta'])) . '</div>';
        }

        $body = $on('label') && !empty($item['label']) ? '<span class="br-label">' . self::e($item['label']) . '</span>' : '';
        $body .= ($o['meta_position'] ?? 'below') === 'above' ? $meta : '';

        if ($on('title') && ($item['title'] ?? '') !== '') {
            $title = self::e($item['title']);
            $body .= '<' . $h . ' class="br-card-title br-title-' . ($o['title_style'] ?? 'light') . '">'
                . ($link !== '' ? '<a href="' . self::e($link) . '">' . $title . '</a>' : $title) . '</' . $h . '>';
        }

        $body .= ($o['meta_position'] ?? 'below') === 'above' ? '' : $meta;
        $body .= $on('text') && trim((string) ($item['text'] ?? '')) !== '' ? '<p class="br-card-text">' . self::text($item['text']) . '</p>' : '';

        $foot = '';

        if ($on('price') && ($item['price'] ?? '') !== '') {
            $foot .= '<span class="br-card-price">' . self::e($item['price_prefix'] ?? '') . ' <strong>' . self::e($item['price']) . '</strong> ' . self::e($item['price_suffix'] ?? '') . '</span>';
        }

        if ($on('button')) {
            $buttons = self::button($item['button'] ?? '', $item['button_url'] ?? '' ?: $link, $o['button_style'] ?? 'btn-link');
            $second  = (string) ($o['button2_url'] ?? '');
            $buttons .= self::button($o['button2'] ?? '', str_starts_with($second, '#') && $link !== '' ? $link . $second : $second, $o['button2_style'] ?? 'btn-primary');
            $foot    .= $buttons !== '' ? '<div class="d-flex flex-wrap gap-3">' . $buttons . '</div>' : '';
        }

        $body .= $foot !== '' ? '<div class="br-card-foot">' . $foot . '</div>' : '';
        $class = 'br-card br-card-' . $style . (!empty($o['featured']) ? ' br-card-featured' : '');

        if ($style === 'row') {
            return '<article class="' . $class . ' row align-items-center" data-reveal><div class="col-12 col-lg-7' . (!empty($o['reverse']) ? ' order-lg-2' : '') . '">' . $media . '</div>'
                . '<div class="col-12 col-lg-5"><div class="br-card-body">' . $body . '</div></div></article>';
        }

        return '<article class="' . $class . '" data-reveal>' . $media . ($body !== '' ? '<div class="br-card-body">' . $body . '</div>' : '') . '</article>';
    }

    /** Bootstrap column classes of a grid of 2, 3 or 4 columns. */
    public static function columns(int $count): string
    {
        return [1 => 'col-12', 2 => 'col-12 col-md-6', 3 => 'col-12 col-md-6 col-lg-4', 4 => 'col-12 col-md-6 col-lg-3'][$count] ?? 'col-12 col-md-6 col-lg-4';
    }

    /** Slider: slides in a scroll-snap track, arrows and counter (js/template.js). */
    public static function slider(array $slides, int $columns): string
    {
        return '<div class="br-slider" style="--br-slides:' . $columns . '" data-slider><div class="br-slider-track" tabindex="0">'
            . implode('', array_map(static fn ($s) => '<div class="br-slide">' . $s . '</div>', $slides)) . '</div>'
            . '<div class="br-slider-controls d-flex align-items-center gap-2 mt-4">'
            . '<button class="br-slider-btn" type="button" data-prev aria-label="' . self::e(Text::_('TPL_BEE_RESORT_PREVIOUS')) . '">&larr;</button>'
            . '<button class="br-slider-btn" type="button" data-next aria-label="' . self::e(Text::_('TPL_BEE_RESORT_NEXT')) . '">&rarr;</button>'
            . '<span class="br-slider-count" aria-live="polite"></span></div></div>';
    }

    /** Filter buttons of a list (js/template.js): category key => label. */
    public static function filter(array $categories, string $target): string
    {
        $html = '<button class="br-filter-btn is-active" type="button" data-filter="*" aria-pressed="true">' . self::e(Text::_('TPL_BEE_RESORT_ALL')) . '</button>';

        foreach ($categories as $key => $label) {
            $html .= '<button class="br-filter-btn" type="button" data-filter="' . self::e($key) . '" aria-pressed="false">' . self::e($label) . '</button>';
        }

        return '<div class="br-filter d-flex flex-wrap gap-2 mb-5" data-filter-for="' . self::e($target) . '">' . $html . '</div>';
    }

    public static function slug($value): string
    {
        return trim(preg_replace('/[^\p{L}\p{N}]+/u', '-', mb_strtolower((string) $value)), '-');
    }

    /* ------------------------------------------------------------------ */
    /*  Articles and custom fields                                         */
    /* ------------------------------------------------------------------ */

    /**
     * Custom fields of an article: name => raw value (arrays for subform fields). A field assigned to the category
     * is there even when empty, so array_key_exists() tells the kind of article (room, story...).
     */
    public static function fields(object $article): array
    {
        static $cache = [];

        $id = (int) $article->id;

        if (!isset($cache[$id])) {
            $cache[$id] = [];

            foreach (FieldsHelper::getFields('com_content.article', $article) as $field) {
                $value = $field->rawvalue;

                if ($field->type === 'subform') {
                    $value = self::subform($value);
                } elseif ($field->type === 'media') {
                    $value = \is_string($value) ? json_decode($value, true) : (array) $value;
                } elseif ($field->type === 'list' && \is_string($value) && $value !== '') {
                    foreach ((array) $field->fieldparams->get('options', []) as $option) {
                        $value = ((array) $option)['value'] === $value ? ((array) $option)['name'] : $value;
                    }
                }

                $cache[$id][$field->name] = $value;
            }
        }

        return $cache[$id];
    }

    /** Rows of a subform custom field, keyed by the name of the sub fields instead of "field12". */
    private static function subform($value): array
    {
        static $names = null;

        if ($names === null) {
            $names = [];

            foreach (FieldsHelper::getFields('com_content.article', null, false, null, true) as $field) {
                $names['field' . $field->id] = $field->name;
            }
        }

        $rows = [];

        foreach ((array) (\is_string($value) ? json_decode($value, true) : $value) as $row) {
            $clean = [];

            foreach ((array) $row as $key => $cell) {
                $clean[$names[$key] ?? $key] = $cell;
            }

            $rows[] = $clean;
        }

        return $rows;
    }

    /**
     * Articles of a category (and its sub categories) as cards.
     * $o: catid, count, featured, ordering (manual|newest|oldest|title|random), meta ("category, date, room-size"...), button
     */
    public static function articles(array $o): array
    {
        $app    = Factory::getApplication();
        $user   = $app->getIdentity();
        $params = $app->getParams('com_content');
        $model  = $app->bootComponent('com_content')->getMVCFactory()->createModel('Articles', 'Site', ['ignore_request' => true]);
        $order  = [
            'newest' => ['a.publish_up', 'DESC'], 'oldest' => ['a.publish_up', 'ASC'], 'title' => ['a.title', 'ASC'],
            'random' => [Factory::getContainer()->get('DatabaseDriver')->getQuery(true)->rand(), ''],
        ][$o['ordering'] ?? ''] ?? ['c.lft, a.ordering', 'ASC'];

        $model->setState('params', $params);
        $model->setState('list.start', 0);
        $model->setState('list.limit', (int) ($o['count'] ?? 0));
        $model->setState('list.ordering', $order[0]);
        $model->setState('list.direction', $order[1]);
        $model->setState('filter.published', 1);
        $model->setState('filter.access', !$params->get('show_noauth'));
        $model->setState('filter.category_id', self::categoryTree((array) ($o['catid'] ?? [])));
        $model->setState('filter.language', $app->getLanguageFilter());

        if (!empty($o['featured'])) {
            $model->setState('filter.featured', 'only');
        }

        // An article page never lists itself.
        if ($current = self::currentArticle()) {
            $model->setState('filter.article_id', $current);
            $model->setState('filter.article_id.include', false);
        }

        return array_map(static fn ($article) => self::articleCard($article, $o), $model->getItems() ?: []);
    }

    /** The categories and all their sub categories (the core model only does it for a single category). */
    private static function categoryTree(array $ids): array
    {
        $ids = array_values(array_filter(array_map('intval', $ids)));

        if (!$ids) {
            return [];
        }

        $db    = Factory::getContainer()->get('DatabaseDriver');
        $query = $db->createQuery()
            ->select('DISTINCT ' . $db->quoteName('c.id'))
            ->from($db->quoteName('#__categories', 'c'))
            ->join('INNER', $db->quoteName('#__categories', 'p'), $db->quoteName('c.lft') . ' BETWEEN ' . $db->quoteName('p.lft') . ' AND ' . $db->quoteName('p.rgt'))
            ->where($db->quoteName('c.extension') . ' = ' . $db->quote('com_content'))
            ->whereIn($db->quoteName('p.id'), $ids);

        return array_map('intval', $db->setQuery($query)->loadColumn()) ?: $ids;
    }

    public static function articleCard(object $article, array $o = []): array
    {
        $fields = self::fields($article);
        $images = new Registry($article->images ?? '');
        $slug   = $article->slug ?? ($article->id . ':' . $article->alias);
        $meta   = [];

        foreach (self::lines(str_replace(',', '|', (string) ($o['meta'] ?? ''))) as $name) {
            $meta[] = match ($name) {
                'category' => $article->category_title,
                'date'     => HTMLHelper::_('date', $article->publish_up, 'd M Y'),
                'price'    => trim(($fields['price-prefix'] ?? '') . ' ' . ($fields['price'] ?? '')),
                default    => \is_scalar($fields[$name] ?? '') ? (string) ($fields[$name] ?? '') : '',
            };
        }

        return [
            'image'        => $images->get('image_intro') ?: $images->get('image_fulltext'),
            'alt'          => $images->get('image_intro_alt') ?: $article->title,
            'tag'          => $fields['badge'] ?? '',
            'label'        => $fields['label'] ?? '' ?: $article->category_title,
            'title'        => $article->title,
            'meta'         => array_filter($meta, 'strlen'),
            'text'         => trim(html_entity_decode(strip_tags((string) $article->introtext), ENT_QUOTES, 'UTF-8')),
            'price_prefix' => $fields['price-prefix'] ?? '',
            'price'        => $fields['price'] ?? '',
            'price_suffix' => $fields['price-suffix'] ?? '',
            'link'         => Route::_(RouteHelper::getArticleRoute($slug, $article->catid, $article->language), false),
            'button'       => $o['button'] ?? '',
            'category'     => $article->category_title,
        ];
    }

    /* ------------------------------------------------------------------ */
    /*  The current page                                                   */
    /* ------------------------------------------------------------------ */

    public static function currentArticle(): int
    {
        $input = Factory::getApplication()->getInput();

        return $input->getCmd('option') === 'com_content' && $input->getCmd('view') === 'article' ? $input->getInt('id') : 0;
    }

    /** An article opened from a list (a room, a story), not the article of the menu item. */
    public static function isDetail(): bool
    {
        $id = self::currentArticle();

        if (!$id) {
            return false;
        }

        $query = Factory::getApplication()->getMenu()->getActive()?->query ?? [];

        return !(($query['view'] ?? '') === 'article' && (int) ($query['id'] ?? 0) === $id);
    }

    /** The page of the active menu item itself, not an article (or a form, a search...) opened from it. */
    public static function isMenuPage(): bool
    {
        $input = Factory::getApplication()->getInput();
        $query = Factory::getApplication()->getMenu()->getActive()?->query ?? [];

        foreach (['option', 'view', 'id'] as $key) {
            if ((string) ($query[$key] ?? '') !== (string) ($key === 'id' ? ($input->getInt('id') ?: '') : $input->getCmd($key, ''))) {
                return false;
            }
        }

        return (bool) $query;
    }

    /** "Show on" of the Section tab: '' every page, "list" not on article pages, "detail" article pages only. */
    public static function isVisible(Registry $params): bool
    {
        $view = (string) $params->get('bee_view', '');

        return $view === '' || ($view === 'detail') === self::isDetail();
    }

    /**
     * What is at the top of the page: "image" (the header lies over it, light text), "plain" (title, no image),
     * "detail" (the article draws its own header), "none". Known before the modules are rendered: body class.
     */
    public static function top(): string
    {
        if (self::isDetail()) {
            return 'detail';
        }

        foreach (ModuleHelper::getModules('hero') as $module) {
            $params = new Registry($module->params);

            if ($params->get('flexstyle') === 'bee_resort|masthead') {
                return self::mastheadImage($params) !== '' ? 'image' : 'plain';
            }

            if ($params->get('flexstyle') === 'bee_resort|slideshow') {
                return self::items(new Registry($params->get('styleconfig'))) ? 'image' : 'none';
            }

            return $params->get('mod_bg_image') ? 'image' : 'none';
        }

        return 'none';
    }

    /** Masthead image: the menu item (Page Display > Masthead), else the module. */
    public static function mastheadImage(Registry $params): string
    {
        $config = new Registry($params->get('styleconfig'));
        $active = Factory::getApplication()->getMenu()->getActive();
        $menu   = $config->get('source', 'menu') === 'menu' && $active ? (string) $active->getParams()->get('bee_masthead_image', '') : '';

        return $menu ?: (string) $params->get('mod_bg_image', '');
    }

    public static function breadcrumbs(string $class = ''): string
    {
        $app   = Factory::getApplication();
        $home  = $app->getMenu()->getDefault($app->getLanguage()->getTag()) ?: $app->getMenu()->getDefault();
        $items = $app->getPathway()->getPathway();
        $html  = '<li class="breadcrumb-item"><a href="' . self::e(Route::_('index.php?Itemid=' . (int) $home->id)) . '">' . self::e(Text::_('TPL_BEE_RESORT_HOME')) . '</a></li>';

        foreach (array_values($items) as $i => $item) {
            $name = self::e(html_entity_decode((string) $item->name, ENT_QUOTES, 'UTF-8'));
            $last = $i === \count($items) - 1;
            $html .= '<li class="breadcrumb-item' . ($last ? ' active" aria-current="page' : '') . '">'
                . (!$last && $item->link ? '<a href="' . self::e(Route::_($item->link, false)) . '">' . $name . '</a>' : $name) . '</li>';
        }

        return '<nav aria-label="' . self::e(Text::_('TPL_BEE_RESORT_BREADCRUMB')) . '"><ol class="breadcrumb br-breadcrumb ' . $class . '">' . $html . '</ol></nav>';
    }

    /* ------------------------------------------------------------------ */
    /*  FAQ, gallery, forms                                                */
    /* ------------------------------------------------------------------ */

    /** Bootstrap accordion. $rows: [[question, answer], ...] */
    public static function accordion(array $rows, string $id, bool $firstOpen = false): string
    {
        HTMLHelper::_('bootstrap.collapse');

        $html = '';

        foreach (array_values($rows) as $i => [$question, $answer]) {
            $open  = $firstOpen && $i === 0;
            $html .= '<div class="accordion-item"><h3 class="accordion-header"><button class="accordion-button' . ($open ? '' : ' collapsed') . '" type="button" data-bs-toggle="collapse" data-bs-target="#' . $id . '-' . $i . '" aria-expanded="' . ($open ? 'true' : 'false') . '" aria-controls="' . $id . '-' . $i . '">'
                . self::e($question) . '</button></h3><div id="' . $id . '-' . $i . '" class="accordion-collapse collapse' . ($open ? ' show' : '') . '"><div class="accordion-body">'
                . ($answer === strip_tags($answer) ? '<p>' . self::text($answer) . '</p>' : $answer) . '</div></div></div>';
        }

        return '<div class="accordion accordion-flush br-accordion" id="' . $id . '" data-reveal>' . $html . '</div>';
    }

    /** Image that opens in the lightbox (js/template.js). */
    public static function zoom($image, $alt, bool $eager = false): string
    {
        return '<a class="br-zoom" href="' . self::e(self::imageUrl($image)) . '" data-lightbox>' . self::image($image, $alt, $eager) . '</a>';
    }

    /**
     * Newsletter form. $config: news_action (URL of the mailing service), news_field (name of its email field).
     * Without a URL the form only shows the thank-you message: nothing is sent or stored.
     */
    public static function newsletter(Registry $config, string $id, string $button = 'btn-primary'): string
    {
        $action = trim((string) $config->get('news_action', ''));
        $action = preg_match('#^https?://#i', $action) ? $action : '';

        return '<form class="br-newsletter d-flex flex-column flex-sm-row align-items-sm-end gap-3" method="post"' . ($action !== '' ? ' action="' . self::e($action) . '" target="_blank"' : ' action="#" data-demo-form') . '>'
            . '<label class="visually-hidden" for="' . $id . '">' . self::e(Text::_('TPL_BEE_RESORT_EMAIL')) . '</label>'
            . '<input id="' . $id . '" class="form-control" type="email" name="' . self::e($config->get('news_field', '') ?: 'EMAIL') . '" placeholder="' . self::e($config->get('news_placeholder', '') ?: Text::_('TPL_BEE_RESORT_EMAIL_HINT')) . '" autocomplete="email" required>'
            . '<button class="btn ' . $button . ' flex-shrink-0" type="submit">' . self::e($config->get('news_button', '') ?: Text::_('TPL_BEE_RESORT_SUBSCRIBE')) . '</button>'
            . '<p class="br-form-note m-0" role="status" hidden>' . self::e($config->get('news_thanks', '') ?: Text::_('TPL_BEE_RESORT_THANKS')) . '</p></form>';
    }

    /**
     * The form of a Joomla contact (Components > Contacts), with its custom fields ("Mail" fields of com_contact).
     * $o: subject (fixed subject, the field is hidden), button
     */
    public static function contactForm(int $id, array $o = []): string
    {
        $app = Factory::getApplication();
        $app->getLanguage()->load('com_contact', JPATH_SITE);
        $app->getLanguage()->load('com_contact', JPATH_SITE . '/components/com_contact');

        /** @var \Joomla\Component\Contact\Site\Model\ContactModel $model */
        $model = $app->bootComponent('com_contact')->getMVCFactory()->createModel('Contact', 'Site', ['ignore_request' => true]);
        $model->setState('params', $app->getParams('com_contact'));
        $model->setState('contact.id', $id);
        $model->setState('filter.published', 1);
        \Joomla\CMS\Form\Form::addFormPath(JPATH_SITE . '/components/com_contact/forms');

        try {
            $contact = $model->getItem($id);
            $form    = $contact ? $model->getForm() : null;
        } catch (\Throwable $e) {
            $form = null;
        }

        if (!$form || !$contact->params->get('show_email_form', 1)) {
            return '';
        }

        $app->getDocument()->getWebAssetManager()->useScript('keepalive')->useScript('form.validate');

        if (!empty($o['subject'])) {
            $form->setFieldAttribute('contact_subject', 'type', 'hidden');
            $form->setValue('contact_subject', null, $o['subject']);
        }

        $order  = ['contact_name' => 1, 'contact_email' => 2, 'contact_subject' => 8, 'contact_message' => 9, 'contact_email_copy' => 10];
        $fields = [];
        $hidden = '';
        $n      = 0;

        foreach ($form->getFieldsets() as $set) {
            foreach ($form->getFieldset($set->name) as $field) {
                $type = strtolower((string) $field->type);

                if ($type === 'spacer') {
                    continue;
                }

                if ($type === 'hidden') {
                    $hidden .= $field->input;
                    continue;
                }

                // Custom fields sit between the email and the subject, tick boxes and the captcha at the end.
                $late       = \in_array($type, ['checkboxes', 'checkbox', 'captcha'], true);
                $wide       = $late || \in_array($type, ['textarea', 'editor', 'subform'], true) || $field->fieldname === 'contact_subject';
                $position   = ($order[$field->fieldname] ?? ($late ? 11 : 5)) * 100 + $n++;
                $fields[$position] = '<div class="' . ($wide ? 'col-12' : 'col-12 col-md-6') . ' br-field br-field-' . $type . '">' . $field->renderField() . '</div>';
            }
        }

        ksort($fields);

        return '<form class="br-form form-validate" action="' . self::e(Route::_('index.php')) . '" method="post" data-reveal><div class="row">' . implode('', $fields)
            . '<div class="col-12"><button class="btn btn-primary validate" type="submit">' . self::e($o['button'] ?? '' ?: Text::_('COM_CONTACT_CONTACT_SEND')) . '</button></div></div>' . $hidden
            . '<input type="hidden" name="option" value="com_contact"><input type="hidden" name="task" value="contact.submit">'
            . '<input type="hidden" name="id" value="' . self::e($contact->slug ?? $id) . '">'
            . HTMLHelper::_('form.token') . '</form>';
    }
}
