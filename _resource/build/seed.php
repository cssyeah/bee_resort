<?php

/**
 * Bee Resort - demo content. Reads the texts and images of _resource/mockup_html and creates the Joomla content:
 * categories, custom fields, articles, contacts, menus, modules, template style.
 *
 *     php _resource/build/seed.php
 *
 * Can be run again: first removes what the previous run created (ids kept in seed.json), never anything else.
 */

error_reporting(E_ALL & ~E_DEPRECATED);
ini_set('display_errors', '1');

require __DIR__ . '/images.php';
require __DIR__ . '/texts.php';
$root = dirname(__DIR__, 2);
define('_JEXEC', 1);
define('JPATH_BASE', $root . DIRECTORY_SEPARATOR . 'administrator');
$_SERVER += ['HTTP_HOST' => 'localhost', 'REQUEST_URI' => '/', 'SCRIPT_NAME' => '/administrator/index.php', 'REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'];
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?: 'localhost';
require JPATH_BASE . '/includes/defines.php';
require JPATH_BASE . '/includes/framework.php';
define('JPATH_COMPONENT', JPATH_ADMINISTRATOR . '/components/com_content');
define('JPATH_COMPONENT_ADMINISTRATOR', JPATH_COMPONENT);
define('JPATH_COMPONENT_SITE', JPATH_SITE . '/components/com_content');

use Joomla\CMS\Factory;
use Joomla\CMS\Session\Session;

$c = Factory::getContainer();
foreach (['session', 'JSession', Session::class, \Joomla\Session\Session::class, \Joomla\Session\SessionInterface::class] as $key) {
    $c->alias($key, 'session.cli');
}
$c->alias('session.web', 'session.cli');
$app = $c->get(\Joomla\CMS\Application\AdministratorApplication::class);
Factory::$application = $app;
$app->createExtensionNamespaceMap();
$db    = $c->get('DatabaseDriver');
$admin = (int) $db->setQuery('SELECT MIN(user_id) FROM #__user_usergroup_map WHERE group_id = 8')->loadResult();
$app->loadIdentity($c->get(\Joomla\CMS\User\UserFactoryInterface::class)->loadUserById($admin));
$lang = $c->get(\Joomla\CMS\Language\LanguageFactoryInterface::class)->createLanguage('en-GB', false);
$app->loadLanguage($lang);
Factory::$language = $lang;
$lang->load('joomla', JPATH_ADMINISTRATOR);
\Joomla\CMS\Plugin\PluginHelper::importPlugin('fields');

/* ---------------------------------------------------------------- tools */

$log = __DIR__ . '/seed.json';
$ids = [];

function model(string $component, string $name)
{
    global $app;

    return $app->bootComponent($component)->getMVCFactory()->createModel($name, 'Administrator', ['ignore_request' => true]);
}

function save(string $component, string $name, string $table, array $data): int
{
    global $ids;
    array_walk_recursive($data, static function (&$v) { $v = \is_string($v) ? localImages($v) : $v; });
    $model = model($component, $name);
    $id    = (int) ($data['id'] ?? 0);
    $model->setState($name . '.id', $id);

    if (!$model->save($data)) {
        throw new RuntimeException("$component $name: " . $model->getError() . ' ' . substr(json_encode($data), 0, 300));
    }

    $new = (int) $model->getState(strtolower($name) . '.id') ?: (int) $model->getState($model->getName() . '.id');

    if (!$id) {
        $ids[$table][] = $new;
        file_put_contents($GLOBALS['log'], json_encode($ids));   // a run that stops half way can be cleaned too
    }

    return $id ?: $new;
}

function clean(): void
{
    global $db, $log;
    $old = is_file($log) ? json_decode(file_get_contents($log), true) : [];

    foreach ($old as $table => $list) {
        $in = implode(',', array_map('intval', $list)) ?: '0';

        if ($table === 'content') {
            foreach (["#__fields_values WHERE item_id IN ($in)", "#__workflow_associations WHERE extension = 'com_content.article' AND item_id IN ($in)", "#__content_frontpage WHERE content_id IN ($in)", "#__contentitem_tag_map WHERE type_alias = 'com_content.article' AND content_item_id IN ($in)", "#__ucm_content WHERE core_type_alias = 'com_content.article' AND core_content_item_id IN ($in)", "#__history WHERE item_id IN ('" . implode("','", array_map(static fn ($i) => 'com_content.article.' . (int) $i, $list)) . "')"] as $sql) {
                $db->setQuery('DELETE FROM ' . $sql)->execute();
            }
        }

        if ($table === 'fields') {
            $db->setQuery("DELETE FROM #__fields_values WHERE field_id IN ($in)")->execute();
            $db->setQuery("DELETE FROM #__fields_categories WHERE field_id IN ($in)")->execute();
        }

        if ($table === 'modules') {
            $db->setQuery("DELETE FROM #__modules_menu WHERE moduleid IN ($in)")->execute();
        }

        // Rows with an asset: remove it too.
        try {
            $assets = $db->setQuery("SELECT asset_id FROM #__$table WHERE id IN ($in)")->loadColumn();
            $assets && $db->setQuery('DELETE FROM #__assets WHERE id > 1 AND id IN (' . implode(',', array_map('intval', $assets)) . ')')->execute();
        } catch (\Throwable) {
        }

        $db->setQuery("DELETE FROM #__$table WHERE id IN ($in)")->execute();
    }
}

/* ---------------------------------------------------------------- mockup reader */

function page(string $name): DOMXPath
{
    static $cache = [];

    if (!isset($cache[$name])) {
        $dom = new DOMDocument();
        // The river photo of the mockup is the skyline of a real city: another photo.
        $html = str_replace('photo-1583417319070-4a69db38a482', $name === 'experiences' ? 'photo-1506929562872-bb421503ef21' : 'photo-1476514525535-07fb3b4ae5f1', globalTexts(file_get_contents(dirname(__DIR__) . "/mockup_html/$name.html")));
        @$dom->loadHTML('<?xml encoding="utf-8"?>' . $html);
        $cache[$name] = new DOMXPath($dom);
    }

    return $cache[$name];
}

function q(string $page, string $class, ?DOMNode $in = null): array
{
    return iterator_to_array(page($page)->query('.//*[contains(concat(" ", normalize-space(@class), " "), " bee-' . $class . ' ")]', $in ?? page($page)->document->documentElement));
}

function sec(string $page, int $i): DOMNode
{
    return page($page)->query('//main/section')->item($i);
}

function txt(?DOMNode $node): string
{
    if (!$node) {
        return '';
    }

    $out = '';

    foreach ($node->childNodes as $child) {
        $out .= $child->nodeName === 'br' ? '{br}' : ($child instanceof DOMText ? $child->data : txt($child));
    }

    $out = str_replace('Six categories', 'Five categories', $out);   // the list has five
    $out = preg_replace('/^\s*Maré Resort\s*\{br\}\s*Maré Island\s*$/u', 'Maré Resort', $out);

    return str_replace('{br}', "\n", trim(preg_replace(['/\s+/u', '/\s*\{br\}\s*/'], [' ', '{br}'], $out)));
}

function one(string $page, string $class, ?DOMNode $in): string
{
    return txt(q($page, $class, $in)[0] ?? null);
}

function img(string $page, ?DOMNode $in): array
{
    $img = $in ? page($page)->query('.//img', $in)->item(0) : null;

    return $img ? ['image' => $img->getAttribute('src'), 'alt' => $img->getAttribute('alt')] : ['image' => '', 'alt' => ''];
}

/** Link of the mockup => Joomla link. Needs the menu ids. */
function href(string $href): string
{
    global $item, $links;

    if (preg_match('/^([a-z-]+)\.html(#.*)?$/', $href, $m)) {
        return isset($links[$m[1]]) ? $links[$m[1]] . ($m[2] ?? '') : 'index.php?Itemid=' . $item[$m[1]] . ($m[2] ?? '');
    }

    return $href;
}

/** Heading, theme, spacing and buttons of a section => module params. */
function head(string $page, DOMNode $sec): array
{
    $box   = q($page, 'heading', $sec)[0] ?? $sec;
    $label = q($page, 'label', $box)[0] ?? q($page, 'label', $sec)[0] ?? null;
    $class = ' ' . $sec->getAttribute('class') . ' ';
    $theme = ['gold' => 'gold', 'dark' => 'green', 'white' => 'white', 'charcoal' => 'charcoal'];
    $out   = [
        'mod_sub_heading' => txt($label), 'mod_heading' => one($page, 'statement', $box), 'mod_desc' => '',
        'mod_spacing_top' => str_contains($class, 'is-flush-top') ? 'no-spacing' : (str_contains($class, 'is-large') ? 'pt-xl' : 'pt-lg'),
        'mod_spacing_bot' => str_contains($class, 'is-large') ? 'pb-xl' : 'pb-lg',
        'bee_theme'       => preg_match('/bee-theme-(\w+)/', $class, $m) ? ($theme[$m[1]] ?? '') : '',
        'bee_anchor'      => str_starts_with($sec->getAttribute('id'), 'bee-') ? '' : $sec->getAttribute('id'),
    ];
    $scope   = q($page, 'heading-row', $sec)[0] ?? q($page, 'split-body', $sec)[0] ?? $box;
    $buttons = [];

    foreach (page($page)->query('.//a[contains(@class, "bee-button") or contains(@class, "bee-link")]', $scope) as $a) {
        if (!str_contains($a->parentNode->getAttribute('class'), 'card') && count($buttons) < 2) {
            $c         = $a->getAttribute('class');
            $buttons[] = [txt($a), href($a->getAttribute('href')), str_contains($c, 'is-outline') ? 'btn-outline-primary' : (str_contains($c, 'is-dark') ? 'btn-primary' : (str_contains($c, 'bee-link') ? 'btn-link' : 'btn-secondary'))];
        }
    }

    if ($buttons) {
        [$out['mod_btn_label'], $out['mod_btn_url'], $out['mod_btn_type']] = $buttons[0];
    }

    if (isset($buttons[1])) {
        $out['styleconfig'] = ['btn2_label' => $buttons[1][0], 'btn2_url' => $buttons[1][1], 'btn2_type' => $buttons[1][2]];
    }

    return $out;
}

function rows(array $rows, string $name = 'items'): array
{
    $out = [];

    foreach (array_values($rows) as $i => $row) {
        $out[$name . $i] = $row;
    }

    return $out;
}

$modules = 0;

/** A flex layout module. $menu: menu ids, [] = every page. */
function flex(string $title, string $layout, string $position, array $menu, array $params, array $config, string $view = ''): int
{
    return module($title, 'mod_bee_flex_layout', $position, $menu, array_replace([
        'flexstyle' => 'bee_resort|' . $layout, 'mod_heading_alignment' => 'start', 'enable_container' => '1', 'bee_view' => $view,
    ], $params, ['styleconfig' => array_replace($params['styleconfig'] ?? [], $config)]));
}

function module(string $title, string $module, string $position, array $menu, array $params, string $content = '', int $show = 0): int
{
    global $modules;

    return save('com_modules', 'Module', 'modules', [
        'id' => 0, 'title' => $title, 'module' => $module, 'position' => $position, 'published' => 1, 'access' => 1, 'client_id' => 0, 'language' => '*',
        'showtitle' => $show, 'content' => $content, 'ordering' => ++$modules, 'note' => '', 'publish_up' => null, 'publish_down' => null,
        'assignment' => $menu ? (min($menu) < 0 ? -1 : 1) : 0, 'assigned' => array_map('abs', $menu),
        'params' => $params + ['moduleclass_sfx' => '', 'cache' => '0', 'module_tag' => 'div', 'header_tag' => 'h3', 'style' => '0'],
    ]);
}

/** Section of the mockup => flex module: heading, theme and buttons are read from the section. */
function section(string $title, string $page, int $i, string $layout, array $config, array $params = [], string $view = '', array $menu = []): int
{
    global $item;

    return flex($title, $layout, 'section-bottom', $menu ?: [$item[$page]], array_replace(head($page, sec($page, $i)), $params), $config, $view);
}

function slides(string $page, int $i): array
{
    return rows(array_map(static fn ($n) => img($page, $n) + ['title' => one($page, 'slider-caption', $n)], q($page, 'slider-item', sec($page, $i))));
}

function venues(string $page, int $i): array
{
    return rows(array_map(static function ($n) use ($page) {
        $a = page($page)->query('.//a[contains(@class, "bee-link")]', $n)->item(0);

        return img($page, $n) + ['title' => one($page, 'venue-card-title', $n) ?: one($page, 'slider-caption', $n), 'text' => one($page, 'venue-card-text', $n), 'button' => txt($a), 'link' => $a ? href($a->getAttribute('href')) : ''];
    }, q($page, 'venue-card', sec($page, $i))));
}

function parts(string $page, int $i, string $class, array $map): array
{
    return rows(array_map(static function ($n) use ($page, $class, $map) {
        $row = array_map(static fn ($part) => one($page, $part, $n), $map);

        if ($use = page($page)->query('.//*[local-name()="use"]', $n)->item(0)) {
            $row['icon'] = str_replace('#i-', '', $use->getAttribute('href') ?: $use->getAttribute('xlink:href'));
        }

        if ($a = page($page)->query('.//a[contains(@class, "bee-button")]', $n)->item(0)) {
            $row += ['button' => txt($a), 'link' => href($a->getAttribute('href'))];
        }

        return $row;
    }, q($page, $class, sec($page, $i))));
}

/** Media tabs of the mockup => slides: the tab is the name in the navigation, the caption is the title. */
function tabs(string $page, int $i): array
{
    $titles = array_map('txt', q($page, 'media-tabs-btn', sec($page, $i)));

    return rows(array_map(static fn ($n, $title) => ['nav' => $title, 'title' => one($page, 'media-tabs-caption', $n)] + img($page, $n), q($page, 'media-tabs-panel', sec($page, $i)), $titles));
}

function faq(string $page, ?DOMNode $in): array
{
    return array_map(static fn ($n) => [one($page, 'faq-question', $n), one($page, 'faq-answer', $n)], q($page, 'faq-item', $in));
}

/** Paragraphs of a block as HTML (without the labels, statements, buttons). */
function prose(string $page, ?DOMNode $in): string
{
    $out = '';

    foreach ($in ? page($page)->query('./p', $in) : [] as $p) {
        if (!str_contains($p->getAttribute('class'), 'statement')) {
            $out .= '<p>' . htmlspecialchars(txt($p), ENT_NOQUOTES) . '</p>';
        }
    }

    return $out;
}

/* ---------------------------------------------------------------- start */

clean();
$item  = ['index' => 101];
$links = [];
$now   = '2026-09-20 08:00:00';

/* ---- categories ---- */

function category(string $title, string $alias, int $parent = 1, string $ext = 'com_content', array $params = []): int
{
    return save('com_categories', 'Category', 'categories', [
        'id' => 0, 'title' => $title, 'alias' => $alias, 'parent_id' => $parent, 'extension' => $ext, 'published' => 1, 'access' => 1, 'language' => '*', 'description' => '',
        'params' => $params + ['category_layout' => '', 'image' => '', 'image_alt' => ''], 'metadata' => ['author' => '', 'robots' => ''],
    ]);
}

$blog = ['category_layout' => '_:blog'];
$cat  = [
    'pages'  => category('Pages', 'pages'),
    'rooms'  => category('Villas & suites', 'villas-suites', 1, 'com_content', $blog),
    'exp'    => category('Experiences', 'experiences', 1, 'com_content', $blog),
    'offers' => category('Special offers', 'special-offers', 1, 'com_content', $blog),
    'blog'   => category('Journal', 'journal', 1, 'com_content', $blog),
];

foreach (['Sea', 'Land', 'Culture'] as $name) {
    $cat[strtolower($name)] = category($name, strtolower($name), $cat['exp'], 'com_content', $blog);
}

foreach (['Travel', 'Gastronomy', 'Wellness', 'News'] as $name) {
    $cat[strtolower($name)] = category($name, strtolower($name), $cat['blog'], 'com_content', $blog);
}

$cat['contact'] = category('Reception', 'reception', 1, 'com_contact');
$cat['events']  = category('Events team', 'events-team', 1, 'com_contact');

/* ---- custom fields ---- */

$field = [];

function group(string $title, string $context, string $note): int
{
    return save('com_fields', 'Group', 'fields_groups', ['id' => 0, 'title' => $title, 'context' => $context, 'state' => 1, 'access' => 1, 'language' => '*', 'description' => $note, 'note' => '', 'params' => ['display_readonly' => '1'], 'default_value' => '']);
}

function field(string $name, string $label, string $type, array $o = []): int
{
    global $field;

    return $field[$name] = save('com_fields', 'Field', 'fields', [
        'id' => 0, 'context' => $o['context'] ?? 'com_content.article', 'group_id' => $o['group'] ?? 0, 'title' => $o['title'] ?? $label, 'name' => $name, 'label' => $label,
        'default_value' => $o['default'] ?? '', 'type' => $type, 'note' => '', 'description' => $o['desc'] ?? '', 'state' => 1, 'required' => $o['required'] ?? 0,
        'only_use_in_subform' => $o['sub'] ?? 0, 'language' => '*', 'access' => 1, 'assigned_cat_ids' => $o['cats'] ?? [0],
        // display 0: the template places the value itself
        'params' => ['hint' => $o['hint'] ?? '', 'class' => '', 'label_class' => '', 'show_on' => '', 'showon' => '', 'render_class' => '', 'value_render_class' => '', 'showlabel' => '1', 'label_render_class' => '', 'display' => $o['display'] ?? '0', 'prefix' => '', 'suffix' => '', 'layout' => '', 'display_readonly' => '2'],
        'fieldparams' => $o['params'] ?? [],
        // Guests fill in the contact forms: without this rule Joomla disables the inputs.
        'rules' => str_ends_with($o['context'] ?? '', '.mail') ? ['core.edit.value' => ['1' => 1]] : [],
    ]);
}

$exp    = [$cat['exp'], $cat['sea'], $cat['land'], $cat['culture']];
$cards  = [$cat['rooms'], $cat['offers'], ...$exp];
$blogs  = [$cat['blog'], $cat['travel'], $cat['gastronomy'], $cat['wellness'], $cat['news']];
$gCard  = group('Card & price', 'com_content.article', 'Shown on the cards of the lists and in the booking box of the article.');
$gSpecs = group('Details', 'com_content.article', 'Every field of this group is a line of the booking box. Add your own fields here.');
$gRoom  = group('Room page', 'com_content.article', 'Sections of the article page.');
$gBlog  = group('Story', 'com_content.article', 'Journal articles.');

field('badge', 'Tag on the image', 'text', ['group' => $gCard, 'cats' => $cards, 'hint' => 'Most booked']);
field('label', 'Label above the title', 'text', ['group' => $gCard, 'cats' => $cards, 'desc' => 'Empty: name of the category.']);
field('price-prefix', 'Before the price', 'text', ['group' => $gCard, 'cats' => $cards, 'hint' => 'From']);
field('price', 'Price', 'text', ['group' => $gCard, 'cats' => $cards, 'hint' => '$480']);
field('price-suffix', 'After the price', 'text', ['group' => $gCard, 'cats' => $cards, 'hint' => '/ night']);
field('price-note', 'After the price (article page)', 'text', ['group' => $gCard, 'cats' => $cards, 'hint' => 'per night, breakfast included']);
field('book-label', 'Booking button', 'text', ['group' => $gCard, 'cats' => $cards, 'default' => 'Check availability']);
$bookUrl = field('book-url', 'Booking link', 'text', ['group' => $gCard, 'cats' => $cards, 'desc' => 'Your booking engine, or a menu item: index.php?Itemid=101. The default value (Content > Fields) is used when empty.']);
field('book-note', 'Note under the button', 'textarea', ['group' => $gCard, 'cats' => $cards, 'default' => 'Best rate guaranteed when booking direct. Free cancellation up to 14 days before arrival.', 'params' => ['rows' => '3', 'filter' => '\\Joomla\\CMS\\Component\\ComponentHelper::filterText']]);

foreach (['room-size' => ['Size', '120 m²'], 'room-guests' => ['Guests', '3 guests'], 'room-bed' => ['Bed', 'King bed'], 'room-view' => ['View', 'Sea view'], 'room-pool' => ['Pool', ''], 'room-bathroom' => ['Bathroom', '']] as $name => [$label, $hint]) {
    field($name, $label, 'text', ['group' => $gSpecs, 'cats' => [$cat['rooms']], 'hint' => $hint]);
}

field('room-times', 'Check-in / out', 'text', ['group' => $gSpecs, 'cats' => [$cat['rooms']], 'default' => '14:00 / 12:00']);
field('duration', 'Duration', 'text', ['group' => $gSpecs, 'cats' => $exp, 'hint' => 'Half day']);
field('valid', 'Valid', 'text', ['group' => $gSpecs, 'cats' => [$cat['offers']], 'hint' => 'Until 20 December 2026']);
field('amenities', 'Amenities', 'textarea', ['group' => $gRoom, 'cats' => $cards, 'desc' => 'One per line.', 'params' => ['rows' => '8', 'filter' => '\\Joomla\\CMS\\Component\\ComponentHelper::filterText']]);
$fImage = field('gallery-image', 'Photo', 'media', ['sub' => 1, 'group' => $gRoom]);
$fQ     = field('faq-question', 'Question', 'text', ['sub' => 1, 'group' => $gRoom]);
$fA     = field('faq-answer', 'Answer', 'textarea', ['sub' => 1, 'group' => $gRoom, 'params' => ['rows' => '3', 'filter' => '\\Joomla\\CMS\\Component\\ComponentHelper::filterText']]);
$sub    = static fn (int ...$list) => ['repeat' => '1', 'options' => rows(array_map(static fn ($id) => ['customfield' => (string) $id, 'render_values' => '1'], $list), 'option')];
field('gallery', 'More photos', 'subform', ['group' => $gRoom, 'cats' => $cards, 'desc' => 'The first photo is the full article image (tab Images and Links).', 'params' => $sub($fImage)]);
field('faq', 'Good to know', 'subform', ['group' => $gRoom, 'cats' => $cards, 'params' => $sub($fQ, $fA)]);
field('read-time', 'Reading time', 'text', ['group' => $gBlog, 'cats' => $blogs, 'hint' => '8 min read']);
field('author-photo', 'Author photo', 'media', ['group' => $gBlog, 'cats' => $blogs]);
field('author-bio', 'About the author', 'textarea', ['group' => $gBlog, 'cats' => $blogs, 'params' => ['rows' => '3', 'filter' => '\\Joomla\\CMS\\Component\\ComponentHelper::filterText']]);

// Fields of the contact forms.
$mail = ['context' => 'com_contact.mail'];
$opts = static fn (string ...$list) => ['multiple' => '0', 'header' => '', 'options' => rows(array_map(static fn ($t) => ['name' => $t, 'value' => $t], $list), 'options')];
field('phone', 'Phone', 'text', $mail + ['cats' => [$cat['contact'], $cat['events']], 'params' => ['filter' => 'tel']]);
field('topic', 'Topic', 'list', $mail + ['cats' => [$cat['contact']], 'default' => 'Reservation', 'params' => $opts('Reservation', 'Restaurant booking', 'Spa appointment', 'Events & weddings', 'Press', 'Other')]);
field('event-type', 'Type of event', 'list', $mail + ['cats' => [$cat['events']], 'default' => 'Wedding', 'params' => $opts('Wedding', 'Corporate retreat', 'Private celebration', 'Resort buy-out')]);
field('event-guests', 'Number of guests', 'text', $mail + ['cats' => [$cat['events']], 'hint' => 'e.g. 80', 'params' => ['filter' => 'integer']]);
field('event-date', 'Preferred date', 'calendar', $mail + ['cats' => [$cat['events']], 'params' => ['showtime' => '0']]);
field('consent', 'Consent', 'checkboxes', $mail + ['cats' => [$cat['contact'], $cat['events']], 'required' => 1, 'params' => ['options' => rows([['name' => 'I agree to the privacy policy and to being contacted about my request.', 'value' => 'yes']], 'options')]]);

/* ---- articles ---- */

$order = [];

function article(string $title, string $alias, int $catid, string $intro, string $full = '', array $o = []): int
{
    global $field, $now, $order, $db, $admin;
    [$image, $alt] = $o['image'] ?? ['', ''];
    $id = save('com_content', 'Article', 'content', [
        'id' => 0, 'title' => $title, 'alias' => $alias, 'catid' => $catid, 'state' => 1, 'access' => 1, 'language' => '*', 'featured' => $o['featured'] ?? 0,
        'introtext' => $intro, 'fulltext' => $full, 'created' => $o['date'] ?? $now, 'publish_up' => $o['date'] ?? $now, 'created_by' => $admin, 'created_by_alias' => $o['author'] ?? '',
        'images' => ['image_intro' => $image, 'image_intro_alt' => $alt, 'image_fulltext' => $o['large'] ?? $image, 'image_fulltext_alt' => $alt, 'image_intro_caption' => '', 'image_fulltext_caption' => '', 'float_intro' => '', 'float_fulltext' => ''],
        'urls' => [], 'attribs' => ['article_layout' => '', 'show_title' => ''], 'metadata' => ['robots' => '', 'author' => '', 'rights' => ''], 'metadesc' => mb_substr(strip_tags($intro), 0, 155), 'metakey' => '', 'tags' => $o['tags'] ?? [],
    ]);
    $order[$id] = \count($order) + 1;

    foreach ($o['fields'] ?? [] as $name => $value) {
        if ($value !== '' && $value !== []) {
            $row = (object) ['field_id' => $field[$name], 'item_id' => (string) $id, 'value' => \is_array($value) ? json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : $value];
            $row->value = localImages($row->value);
            $db->insertObject('#__fields_values', $row);
        }
    }

    return $id;
}

$media = static fn (string $url, string $alt) => ['imagefile' => $url, 'alt_text' => $alt];
$pics  = static fn (array $list) => rows(array_map(static fn ($p) => ['field' . $fImage => $media($p['image'], $p['alt'])], $list), 'row');
$faqs  = static fn (array $list) => rows(array_map(static fn ($p) => ['field' . $fQ => $p[0], 'field' . $fA => $p[1]], $list), 'row');

// Rooms: the detail page of the mockup is the Jungle Pool Villa, its photos and answers serve the other rooms too.
$roomPhotos = array_slice(array_map(static fn ($n) => img('room-detail', $n), q('room-detail', 'gallery-item')), 1);
$roomFaq    = faq('room-detail', sec('room-detail', 2));
$roomText   = [
    'Garden Suite'      => ['room-pool' => '', 'room-bathroom' => 'Stone bathtub', 'text' => '<p>The suites stand in a quiet row beneath old tamarind trees, two minutes on foot from the beach. Timber shutters open onto a shaded veranda with a daybed, and the garden comes right up to the steps.</p><p>Inside, lime plaster and rattan keep the rooms cool. The deep stone bathtub faces a private courtyard.</p>'],
    'Ocean View Suite'  => ['room-pool' => '', 'room-bathroom' => 'Rain shower', 'text' => '<p>Set on the hillside, the suites look west over the whole of Coral Bay. Fold the shutters away and the bedroom becomes a terrace: a daybed, a low table and the sound of the tide below.</p><p>A rollaway bed for one child can be added at no extra charge.</p>'],
    'Jungle Pool Villa' => ['room-pool' => 'Private, 8 m', 'room-bathroom' => 'Open-air', 'text' => ''],
    'Ocean Villa'       => ['room-pool' => 'Private, infinity', 'room-bathroom' => 'Open-air', 'text' => '<p>Built on stilts over the shallow lagoon, the Ocean Villa has water on three sides. A glass panel in the living room floor shows the fish passing by, and a ladder leads from the deck straight into the sea.</p><p>Two bedrooms share an infinity pool and a sunset terrace.</p>'],
    'Maré Residence'    => ['room-pool' => 'Private, 20 m', 'room-bathroom' => 'Three', 'text' => '<p>The Residence is a beachfront house for families and friends: three bedrooms, a long table for ten and a 20-metre pool that ends at the sand.</p><p>A private butler looks after the house, and a chef cooks on request in the open kitchen.</p>'],
];
$room = [];

foreach (q('accommodations', 'room-card', sec('accommodations', 2)) as $n) {
    $title = one('accommodations', 'room-card-title', $n);
    $meta  = array_map('txt', iterator_to_array(page('accommodations')->query('.//*[contains(@class, "bee-room-card-meta")]/span', $n)));
    preg_match('/^(\D*)\s*(\$[\d,]+)\s*(.*)$/', one('accommodations', 'room-card-price', $n), $price);
    $photo = img('accommodations', $n);
    $first = $title === 'Jungle Pool Villa';
    $body  = $first ? prose('room-detail', q('room-detail', 'rich-text')[0]) : '<p>' . one('accommodations', 'room-card-text', $n) . '</p>' . $roomText[$title]['text'];
    $specs = $first ? ['3 guests', 'King bed', 'Forest & sea view'] : [str_replace(['2 adults + 1 child'], ['2 adults + 1 child'], $meta[1]), $meta[2], $meta[3]];

    if ($title === 'Ocean Villa') {
        $specs = ['4 guests', '2 king beds', 'Over the water'];
    } elseif ($title === 'Maré Residence') {
        $specs = ['8 guests', '3 bedrooms', 'Beachfront'];
    }

    $room[$title] = article($title, Joomla\CMS\Filter\OutputFilter::stringURLSafe($title), $cat['rooms'], '<p>' . one('accommodations', 'room-card-text', $n) . '</p>', $body, [
        'image' => [$photo['image'], $photo['alt']], 'large' => str_replace('w=1200', 'w=1600', $photo['image']),
        'fields' => [
            'badge' => one('accommodations', 'room-card-tag', $n), 'label' => one('accommodations', 'label', $n), 'price-prefix' => 'From', 'price' => $price[2], 'price-suffix' => '/ night', 'price-note' => 'per night, breakfast included',
            'room-size' => $meta[0], 'room-guests' => $specs[0], 'room-bed' => $specs[1], 'room-view' => $specs[2], 'room-pool' => $roomText[$title]['room-pool'], 'room-bathroom' => $roomText[$title]['room-bathroom'],
            'amenities' => implode("\n", array_map('txt', iterator_to_array(page('room-detail')->query('//*[contains(@class, "bee-amenities")]/li')))),
            'gallery' => $pics($roomPhotos), 'faq' => $faqs($roomFaq),
        ],
    ]);
}

// Experiences
foreach (q('experiences', 'venue-card', sec('experiences', 2)) as $n) {
    $title = one('experiences', 'venue-card-title', $n);
    [, $duration, $price] = array_map('trim', explode('·', one('experiences', 'venue-card-hours', $n)));
    $photo = img('experiences', $n);
    $text  = '<p>' . one('experiences', 'venue-card-text', $n) . '</p>';
    $from  = str_starts_with($price, 'From ');
    article($title, Joomla\CMS\Filter\OutputFilter::stringURLSafe($title), $cat[$n->getAttribute('data-category')], $text, $text . '<p>Groups are small, schedules are loose and every journey ends with something good to eat. Your Island Host confirms the departure time the evening before, and looks after transfers, equipment and drinking water.</p>', [
        'image' => [$photo['image'], $photo['alt']], 'large' => str_replace('w=800', 'w=1800', $photo['image']),
        'fields' => ['price-prefix' => $from ? 'From' : '', 'price' => $from ? substr($price, 5) : $price, 'price-note' => $from ? 'per person' : ' ', 'duration' => $duration, 'book-label' => $title === 'Beyond the island' ? 'Enquire' : 'Reserve', 'book-note' => 'Free cancellation until 18:00 the day before.', 'amenities' => "Local guide\nTransfers from the resort\nEquipment\nWater and a light snack"],
    ]);
}

// Offers
foreach (q('offers', 'offer-card', sec('offers', 1)) as $n) {
    $title = one('offers', 'offer-card-title', $n);
    $price = one('offers', 'offer-card-price', $n);
    $photo = img('offers', $n);
    $text  = '<p>' . one('offers', 'offer-card-text', $n) . '</p>';
    preg_match('/^(From|Save)\s+(\S+)\s*(.*)$/', $price, $m);
    article($title, Joomla\CMS\Filter\OutputFilter::stringURLSafe($title), $cat['offers'], $text, $text . '<p>Offers are booked directly with our reservation team and cannot be combined with each other. Prices are per villa in USD and exclude service charge and local taxes.</p>', [
        'image' => [$photo['image'], $photo['alt']], 'large' => str_replace('w=800', 'w=1800', $photo['image']),
        'fields' => ['label' => one('offers', 'label', $n), 'price-prefix' => $m[1], 'price' => $m[2], 'price-suffix' => $m[3], 'valid' => 'All year, except 24 Dec – 5 Jan', 'book-label' => 'Book offer'],
    ]);
}

// Journal
$tag = [];

foreach (['Travel', 'River life', 'Itinerary', 'Food', 'Reef', 'Yoga'] as $name) {
    $tag[$name] = save('com_tags', 'Tag', 'tags', ['id' => 0, 'title' => $name, 'alias' => Joomla\CMS\Filter\OutputFilter::stringURLSafe($name), 'parent_id' => 1, 'published' => 1, 'access' => 1, 'language' => '*', 'description' => '', 'params' => [], 'metadata' => [], 'images' => [], 'note' => '']);
}

$storyDom = q('blog-detail', 'article-body')[0];
$story    = '';

foreach ($storyDom->childNodes as $n) {
    if ($n instanceof DOMElement && !preg_match('/article-share|author-box/', $n->getAttribute('class'))) {
        $story .= $storyDom->ownerDocument->saveHTML($n);
    }
}

$story  = str_replace([' class="bee-h4"', ' class="bee-h5"', ' loading="lazy"'], '', $story);
$author = q('blog-detail', 'author-box')[0];
$people = [
    'Daniel Weber' => [img('blog-detail', $author)['image'], txt(page('blog-detail')->query('.//p', $author)->item(0))],
    'Sofia Lind'  => ['https://images.unsplash.com/photo-1438761681033-6461ffad8d80?auto=format&fit=crop&w=200&q=80', 'Spa director of Maré. Grew up by the harbour and learned the island herbs from her grandmother.'],
    'Elena Costa'  => ['https://images.unsplash.com/photo-1494790108377-be9c29b29330?auto=format&fit=crop&w=200&q=80', 'Executive chef of Maré. Meets the boats at the North Point jetty every morning at six.'],
];
$byCat   = ['travel' => ['Daniel Weber', ['Travel', 'Itinerary']], 'gastronomy' => ['Elena Costa', ['Food']], 'wellness' => ['Sofia Lind', ['Yoga']], 'news' => ['Daniel Weber', ['Reef']]];
$generic = '<p>We asked the people who know it best: the ones who live here. What follows is a short guide put together over a season of early mornings, long lunches and conversations on the beach.</p><h2>Where to begin</h2><p>Start early. The island is at its softest before eight, when the light is low, the boats are coming in and the markets are still setting up. Bring small notes, a hat and no fixed plan.</p><blockquote>“The best hour of the day here is the one you did not plan.”</blockquote><h2>Take it slowly</h2><p>Choose one thing a day and give it the time it deserves. Our Island Hosts can arrange transport, introductions and a table for lunch, or simply mark a few places on a map and leave the rest to you.</p>';
$posts = [['blog', sec('blog', 1), 'travel'], ...array_map(static fn ($n) => ['blog', $n, $n->getAttribute('data-category')], q('blog', 'blog-card', sec('blog', 2)))];

foreach ($posts as $i => [$p, $n, $c]) {
    $title = one($p, 'blog-card-title', $n);
    $spans = array_map('txt', iterator_to_array(page($p)->query('.//*[contains(@class, "bee-blog-card-meta")]/span', $n)));
    $photo = img($p, $n);
    [$who, $tags] = $byCat[$c];
    article($title, Joomla\CMS\Filter\OutputFilter::stringURLSafe($title), $cat[$c], '<p>' . one($p, 'blog-card-excerpt', $n) . '</p>', $i === 0 ? $story : '<p>' . one($p, 'blog-card-excerpt', $n) . '</p>' . $generic, [
        'image' => [$photo['image'], $photo['alt']], 'large' => preg_replace('/w=\d+/', 'w=2000', $photo['image']), 'author' => $who,
        'date' => (new DateTime($spans[1]))->format('Y-m-d') . ' 08:00:00', 'featured' => $i < 3 ? 1 : 0, 'tags' => array_map(static fn ($t) => $tag[$t], $i === 0 ? ['Travel', 'River life', 'Itinerary'] : $tags),
        'fields' => ['read-time' => $spans[2] ?? (4 + $i % 4) . ' min read', 'author-photo' => $media($people[$who][0], $who), 'author-bio' => $people[$who][1]],
    ]);
}

// Pages built with modules: the article only holds a summary (search, metas).
$pages = [];

foreach (['about' => 'About us', 'vision' => 'Vision & values', 'gallery' => 'Gallery', 'dining' => 'Dining', 'spa' => 'Wellness & Spa', 'events' => 'Weddings & events'] as $p => $title) {
    $pages[$p] = article($title, Joomla\CMS\Filter\OutputFilter::stringURLSafe($title), $cat['pages'], '<p>' . (one($p, 'page-hero-lead', null) ?: 'Maré began in 2014 as six bamboo bungalows on an empty beach at the northern tip of the island.') . '</p><p>This page is built with modules (Content &gt; Site Modules, positions hero and section-bottom): its text is only shown with the layout "Default".</p>');
}

// At the end: saving an article renumbers its category.
foreach ($order as $id => $n) {
    $db->setQuery("UPDATE #__content SET ordering = $n WHERE id = $id")->execute();
}

/* ---- contacts ---- */

$contact = [];

foreach (['contact' => ['Reservations', 'stay@example.com', '+1 202 555 0188'], 'events' => ['Events & weddings', 'events@example.com', '+1 202 555 0188']] as $key => [$name, $mailto, $tel]) {
    $contact[$key] = save('com_contact', 'Contact', 'contact_details', [
        'id' => 0, 'name' => $name, 'alias' => Joomla\CMS\Filter\OutputFilter::stringURLSafe($name), 'catid' => $cat[$key], 'published' => 1, 'access' => 1, 'language' => '*', 'email_to' => $mailto, 'telephone' => $tel,
        'address' => '1 Coral Bay Road', 'suburb' => 'Maré Island', 'state' => '', 'country' => '', 'con_position' => '', 'misc' => '', 'image' => '', 'user_id' => 0, 'created_by' => $admin, 'featured' => 0,
        'params' => ['show_email_form' => '1', 'show_email_copy' => '0', 'custom_reply' => '0', 'redirect' => ''], 'metadata' => ['robots' => '', 'rights' => ''], 'metakey' => '', 'metadesc' => '', 'tags' => [],
    ]);
}

/* ---- menus ---- */

function menutype(string $type, string $title): void
{
    global $db, $ids;

    if (!$db->setQuery('SELECT id FROM #__menu_types WHERE menutype = ' . $db->quote($type))->loadResult()) {
        save('com_menus', 'Menu', 'menu_types', ['id' => 0, 'menutype' => $type, 'title' => $title, 'description' => '', 'client_id' => 0]);
    }
}

function item(string $title, string $alias, string $type, string $link, array $o = []): int
{
    global $db;
    $component = $type === 'component' && preg_match('/option=(\w+)/', $link, $m) ? (int) $db->setQuery('SELECT extension_id FROM #__extensions WHERE type = "component" AND element = ' . $db->quote($m[1]))->loadResult() : 0;

    return save('com_menus', 'Item', 'menu', [
        'id' => $o['id'] ?? 0, 'menutype' => $o['menu'] ?? 'mainmenu', 'title' => $title, 'alias' => $alias, 'type' => $type, 'link' => $link, 'component_id' => $component, 'parent_id' => $o['parent'] ?? 1,
        'published' => 1, 'access' => 1, 'language' => '*', 'home' => $o['home'] ?? 0, 'client_id' => 0, 'browserNav' => 0, 'template_style_id' => 0, 'note' => '', 'img' => '', 'menuordering' => -2,
        'params' => ($o['params'] ?? []) + ['menu_show' => 1, 'menu_text' => 1, 'page_title' => '', 'show_page_heading' => '1', 'page_heading' => '', 'pageclass_sfx' => ''],
    ]);
}

/** Masthead of a page: title, lead and image of the mockup, saved in the menu item. */
function masthead(string $p): array
{
    $hero = sec($p, 0);
    $lead = one($p, 'page-hero-lead', $hero);

    return [
        'page_heading' => one($p, 'page-hero-title', $hero), 'bee_masthead_desc' => $lead ? '<p>' . htmlspecialchars($lead, ENT_NOQUOTES) . '</p>' : '',
        'bee_masthead_image' => img($p, $hero)['image'], 'pageclass_sfx' => str_contains($hero->getAttribute('class'), 'is-short') ? 'masthead-short' : '',
    ];
}

$desc    = static fn (string $text) => ['bee_desc' => $text];
$article = static fn (string $p) => 'index.php?option=com_content&view=article&id=' . $pages[$p];
$list    = static fn (string $c) => 'index.php?option=com_content&view=category&layout=blog&id=' . $cat[$c];
$alias   = static fn (string $title, string $slug) => item($title, $slug, 'alias', 'index.php?Itemid=', ['params' => ['aliasoptions' => 101]]);
$home    = json_decode($db->setQuery('SELECT params FROM #__menu WHERE id = 101')->loadResult(), true);
item('Home', 'home', 'component', 'index.php?option=com_content&view=featured', ['id' => 101, 'home' => 1, 'params' => array_replace($home, ['page_title' => 'Maré Resort & Spa', 'show_feed_link' => '0'])]);

$pResort = $alias('Resort', 'resort');
$item['about']   = item('About us', 'about-us', 'component', $article('about'), ['parent' => $pResort, 'params' => masthead('about') + $desc('Our story and the people behind Maré')]);
$item['vision']  = item('Vision & values', 'vision-values', 'component', $article('vision'), ['parent' => $pResort, 'params' => masthead('vision') + $desc('Sustainability and our goals for 2030')]);
$item['gallery'] = item('Gallery', 'gallery', 'component', $article('gallery'), ['parent' => $pResort, 'params' => masthead('gallery') + $desc('A glimpse of days at Maré')]);

$pStay = $alias('Stay', 'stay');
$item['accommodations'] = item('Villas & suites', 'villas-suites', 'component', $list('rooms'), ['parent' => $pStay, 'params' => masthead('accommodations') + $desc('Five categories, fifty-two keys')]);
$links['room-detail']   = 'index.php?option=com_content&view=article&id=' . $room['Jungle Pool Villa'] . '&catid=' . $cat['rooms'] . '&Itemid=' . $item['accommodations'];
item('Jungle Pool Villa', 'jungle-pool-villa-link', 'url', $links['room-detail'], ['parent' => $pStay, 'params' => $desc('Our most private hideaway')]);
$item['offers'] = item('Special offers', 'special-offers', 'component', $list('offers'), ['parent' => $pStay, 'params' => masthead('offers') + $desc('Packages and best direct rates')]);

$item['dining'] = item('Dining', 'dining', 'component', $article('dining'), ['params' => masthead('dining')]);

foreach ([['Ember', 'ember', 'Wood-fire kitchen on the sand'], ['The Courtyard', 'courtyard', 'Garden café, breakfast & lunch'], ['Cloud Bar', 'cloud-bar', 'Rooftop sunset cocktails']] as [$t, $a, $d]) {
    item($t, $a, 'url', 'index.php?Itemid=' . $item['dining'] . '#' . $a, ['parent' => $item['dining'], 'params' => $desc($d)]);
}

$item['spa'] = item('Spa', 'spa', 'component', $article('spa'), ['params' => masthead('spa')]);
$pExp = $alias('Experiences', 'experiences');
$item['experiences'] = item('Island experiences', 'island-experiences', 'component', $list('exp'), ['parent' => $pExp, 'params' => masthead('experiences') + $desc('Sea, land and culture')]);
$item['events']      = item('Weddings & events', 'weddings-events', 'component', $article('events'), ['parent' => $pExp, 'params' => masthead('events') + $desc('Spaces for 10 to 240 guests')]);
$item['blog']        = item('Journal', 'journal', 'component', $list('blog'), ['params' => masthead('blog') + ['num_leading_articles' => '1', 'num_intro_articles' => '6', 'num_columns' => '3', 'num_links' => '0', 'orderby_sec' => 'rdate', 'orderby_pri' => 'none', 'order_date' => 'published', 'show_subcategory_content' => '-1', 'show_pagination' => '2']]);
$item['contact']     = item('Contact', 'contact', 'component', 'index.php?option=com_contact&view=contact&id=' . $contact['contact'], ['params' => masthead('contact')]);
$links['blog-detail'] = 'index.php?Itemid=' . $item['blog'];

foreach ([[$pResort, 'about'], [$pStay, 'accommodations'], [$pExp, 'experiences']] as [$id, $target]) {
    $params = json_decode($db->setQuery('SELECT params FROM #__menu WHERE id = ' . $id)->loadResult(), true);
    $params['aliasoptions'] = $item[$target];
    $db->setQuery('UPDATE #__menu SET params = ' . $db->quote(json_encode($params)) . ' WHERE id = ' . $id)->execute();
}

menutype('footer', 'Footer');

foreach ([['Who we are', 'about', ''], ['Vision & sustainability', 'vision', ''], ['Special offers', 'offers', ''], ['Gallery', 'gallery', ''], ['FAQ', 'contact', '#faq']] as $i => [$t, $p, $hash]) {
    $hash ? item($t, 'f-faq', 'url', 'index.php?Itemid=' . $item[$p] . $hash, ['menu' => 'footer']) : item($t, 'f-' . $p, 'alias', 'index.php?Itemid=', ['menu' => 'footer', 'params' => ['aliasoptions' => $item[$p]]]);
}

$db->setQuery('UPDATE #__fields SET default_value = ' . $db->quote('index.php?Itemid=' . $item['contact']) . ' WHERE id = ' . $bookUrl)->execute();
$db->setQuery('UPDATE #__contact_details SET params = JSON_SET(params, "$.redirect", ' . $db->quote('index.php?Itemid=' . $item['events'] . '#enquire') . ') WHERE id = ' . $contact['events'])->execute();

// Link of the story to the contact page: the menu did not exist yet.
$db->setQuery('UPDATE #__content SET `fulltext` = REPLACE(`fulltext`, ' . $db->quote('href="contact.html"') . ', ' . $db->quote('href="index.php?Itemid=' . $item['contact'] . '"') . ') WHERE catid = ' . $cat['travel'])->execute();

/* ---- modules ---- */

$heading = static fn (string $place, array $more = []) => ['heading_position' => $place] + $more;

module('Main menu', 'mod_menu', 'mainmenu', [], ['menutype' => 'mainmenu', 'startLevel' => 1, 'endLevel' => 0, 'showAllChildren' => 1, 'layout' => '_:default']);
module('Book button', 'mod_custom', 'header-end', [], ['prepare_content' => 0, 'layout' => '_:default'], '<a class="btn btn-secondary" href="index.php?Itemid=' . $item['accommodations'] . '#rooms">Book</a>');

flex('Slideshow - Home', 'slideshow', 'hero', [101], [], ['h1' => 1, 'align' => 'center', 'valign' => 'center', 'arrows_position' => 'sides', 'dots_style' => 'dots', 'items' => rows([
    img('index', sec('index', 0)) + ['title' => 'MARÉ', 'title_style' => 'wordmark', 'text' => 'Resort & Spa'],
    ['image' => 'images/bee-resort/mare-terraces-above-the-bay-1800.jpg', 'alt' => 'Pool terraces above the bay', 'label' => 'Villas & suites', 'title' => "Between the forest\nand the sea.", 'text' => 'Fifty-two villas, local timber, open sky and the sound of the tide.', 'button' => 'Discover the villas', 'link' => 'index.php?Itemid=' . $item['accommodations'], 'button2' => 'Special offers', 'link2' => 'index.php?Itemid=' . $item['offers']],
    ['image' => 'images/bee-resort/table-set-for-two-by-the-water-1800.jpg', 'alt' => 'Tables on a terrace by the water', 'label' => 'Dining', 'title' => "Dinner where\nthe boats come in.", 'text' => 'Wood-fire cooking, a garden café and a rooftop bar at sunset.', 'button' => 'See the restaurants', 'link' => 'index.php?Itemid=' . $item['dining']],
])]);
$named = ['align' => 'start', 'valign' => 'end', 'arrows_position' => 'bottom', 'dots_style' => 'names'];
flex('Masthead - All pages (from the menu item)', 'masthead', 'hero', [-101], [], ['source' => 'menu', 'size' => 'tall', 'align' => 'start']);

$slider = ['display' => 'slider', 'card_style' => 'caption', 'ratio' => 'tall', 'show_text' => 0, 'show_button' => 0];
$venue  = ['ratio' => '3x4', 'title_style' => 'regular', 'show_text' => 1, 'show_button' => 1];
$direct = parts('index', 11, 'direction-item', ['title' => 'direction-time', 'text' => 'direction-label']);

// Home
section('Home - Introduction', 'index', 1, 'cards', $heading('aside', $slider + ['columns' => 3, 'items' => slides('index', 1)]));
section('Home - Accommodations', 'index', 2, 'cards', $heading('aside', ['heading_sticky' => 1, 'source' => 'articles', 'catid' => [$cat['rooms']], 'count' => 3, 'ordering' => 'manual', 'featured' => 0, 'meta' => 'room-size, room-guests', 'button_label' => 'Discover', 'columns' => 3, 'show_meta' => 1, 'show_text' => 0]));
section('Home - Villa slideshow', 'index', 3, 'slideshow', $named + ['items' => tabs('index', 3)]);
section('Home - Gastronomy', 'index', 4, 'cards', $heading('aside', $venue + ['heading_sticky' => 1, 'columns' => 2, 'items' => venues('index', 4)]));
section('Home - Cloud Bar', 'index', 5, 'content', ['arrangement' => 'aside-media', 'image_ratio' => '16x10'] + ['image' => img('index', sec('index', 5))['image'], 'image_alt' => img('index', sec('index', 5))['alt']]);
$agenda = ['marker' => 'agenda-date', 'title' => 'agenda-title', 'text' => 'agenda-text'];
section('Home - Island diary', 'index', 6, 'list', $heading('top', ['item_style' => 'agenda', 'columns' => 4, 'show_button' => 1, 'items' => parts('index', 6, 'agenda-item', $agenda)]));
section('Home - Wellness', 'index', 7, 'cards', $heading('aside', $slider + ['heading_sticky' => 1, 'columns' => 2, 'items' => slides('index', 7)]));
section('Home - Events', 'index', 8, 'cards', $heading('aside', ['heading_sticky' => 1, 'ratio' => '3x4', 'card_style' => 'caption', 'columns' => 2, 'show_text' => 0, 'show_button' => 0, 'items' => venues('index', 8)]));
section('Home - Guest notes', 'index', 9, 'list', $heading('top', ['item_style' => 'testimonial', 'columns' => 3, 'items' => parts('index', 9, 'testimonial', ['title' => 'testimonial-author', 'text' => 'testimonial-text'])]));
$journal = ['source' => 'articles', 'catid' => [$cat['blog']], 'count' => 3, 'ordering' => 'newest', 'meta' => 'category, date', 'button_label' => 'Read', 'columns' => 3, 'title_style' => 'regular', 'show_meta' => 1, 'meta_position' => 'above', 'show_text' => 0];
section('Home - Journal', 'index', 10, 'cards', $heading('top', $journal));
section('Home - Location', 'index', 11, 'map', $heading('aside', ['address' => 'Baa Atoll, Maldives', 'zoom' => 12, 'items' => $direct]));

// About
$split = static fn (string $p, int $i, string $side, string $body) => ['arrangement' => $side, 'image_ratio' => '4x5', 'image' => img($p, sec($p, $i))['image'], 'image_alt' => img($p, sec($p, $i))['alt'], 'body' => $body];
$quote = static fn (string $p, int $i) => ['arrangement' => 'center', 'show_quote' => 1, 'quote' => one($p, 'quote-text', sec($p, $i)), 'author' => trim(str_replace(one($p, 'quote-role', sec($p, $i)), '', one($p, 'quote-author', sec($p, $i)))), 'role' => one($p, 'quote-role', sec($p, $i))];
$text  = static fn (string $p, int $i) => ['arrangement' => 'aside', 'lead' => 1, 'body' => prose($p, q($p, 'split-body', sec($p, $i))[0])];
$cta   = static function (string $title, string $p, int $i, string $view = '') use ($item): int {
    $sec     = sec($p, $i);
    $params  = head($p, $sec);
    $buttons = array_map(static fn ($a) => [txt($a), href($a->getAttribute('href')), str_contains($a->getAttribute('class'), 'is-outline') ? 'btn-outline-primary' : 'btn-secondary'], q($p, 'button', $sec));
    [$params['mod_btn_label'], $params['mod_btn_url'], $params['mod_btn_type']] = $buttons[0];
    $two = isset($buttons[1]) ? ['btn2_label' => $buttons[1][0], 'btn2_url' => $buttons[1][1], 'btn2_type' => $buttons[1][2]] : ['btn2_label' => ''];

    return flex($title, 'content', 'section-bottom', [$item[$p]], array_replace($params, ['mod_sub_heading' => one($p, 'label', $sec), 'mod_heading' => one($p, 'statement', $sec), 'mod_bg_image' => img($p, $sec)['image'], 'bee_theme' => '']), ['arrangement' => 'center', 'min_height' => '34'] + $two, $view);
};
section('About - Who we are', 'about', 1, 'content', $text('about', 1));
section('About - Figures', 'about', 2, 'list', $heading('none', ['item_style' => 'stat', 'columns' => 4, 'show_title' => 0, 'items' => parts('about', 2, 'stat', ['marker' => 'stat-value', 'text' => 'stat-label'])]));
section('About - Our story', 'about', 3, 'list', $heading('aside', ['heading_sticky' => 1, 'item_style' => 'timeline', 'items' => parts('about', 3, 'timeline-item', ['marker' => 'timeline-year', 'title' => 'timeline-title', 'text' => 'timeline-text'])]));
section('About - Architecture', 'about', 4, 'content', $split('about', 4, 'media-start', prose('about', q('about', 'heading', sec('about', 4))[0])));
section('About - The people', 'about', 5, 'cards', $heading('top', ['columns' => 4, 'ratio' => '4x5', 'title_style' => 'caps', 'show_button' => 0, 'items' => rows(array_map(static fn ($n) => img('about', $n) + ['title' => one('about', 'team-card-name', $n), 'text' => one('about', 'team-card-role', $n)], q('about', 'team-card', sec('about', 5))))]));
section('About - Quote', 'about', 6, 'content', $quote('about', 6), ['mod_sub_heading' => '', 'mod_heading' => '']);
$cta('About - Banner', 'about', 7);

// Vision
section('Vision - Statement', 'vision', 1, 'content', ['arrangement' => 'center']);
section('Vision - Values', 'vision', 2, 'list', $heading('aside', ['heading_sticky' => 1, 'item_style' => 'value', 'columns' => 2, 'items' => parts('vision', 2, 'value', ['marker' => 'value-number', 'title' => 'value-title', 'text' => 'value-text'])]));
$feature = ['title' => 'feature-title', 'text' => 'feature-text'];
section('Vision - Sustainability', 'vision', 3, 'list', $heading('top', ['item_style' => 'feature', 'columns' => 3, 'items' => parts('vision', 3, 'feature', $feature)]));
section('Vision - Goals', 'vision', 4, 'list', $heading('top', ['item_style' => 'stat', 'columns' => 4, 'show_title' => 0, 'items' => parts('vision', 4, 'stat', ['marker' => 'stat-value', 'text' => 'stat-label'])]));
section('Vision - Reef', 'vision', 5, 'content', $split('vision', 5, 'media-end', prose('vision', q('vision', 'heading', sec('vision', 5))[0])));
section('Vision - Quote', 'vision', 6, 'content', $quote('vision', 6), ['mod_sub_heading' => '', 'mod_heading' => '']);

// Villas & suites: list page and article pages
section('Stay - Introduction', 'accommodations', 1, 'content', $text('accommodations', 1), [], 'list');
section('Stay - Rooms', 'accommodations', 2, 'cards', $heading('none', ['source' => 'articles', 'catid' => [$cat['rooms']], 'count' => 0, 'ordering' => 'manual', 'featured' => 0, 'meta' => 'room-size, room-guests, room-bed, room-view', 'button_label' => 'Details', 'display' => 'rows', 'button_style' => 'btn-outline-primary', 'card_button2' => 'Book', 'card_button2_url' => '#book', 'show_tag' => 1, 'show_label' => 1, 'show_meta' => 1, 'show_price' => 1]), ['mod_sub_heading' => '', 'mod_heading' => '', 'mod_btn_label' => '', 'styleconfig' => []], 'list');
section('Stay - Included', 'accommodations', 3, 'list', $heading('top', ['item_style' => 'feature', 'columns' => 3, 'items' => parts('accommodations', 3, 'feature', $feature)]), [], 'list');
$cta('Stay - Banner', 'accommodations', 4, 'list');
$other = static fn (int $c, string $meta, string $button = 'Discover') => ['source' => 'articles', 'catid' => [$c], 'count' => 3, 'ordering' => 'manual', 'featured' => 0, 'meta' => $meta, 'button_label' => $button, 'columns' => 3, 'show_meta' => 1, 'show_text' => 0];
section('Room page - You may also like', 'room-detail', 3, 'cards', $heading('top', $other($cat['rooms'], 'room-size, price')), [], 'detail', [$item['accommodations']]);

// Dining
section('Dining - Our cuisine', 'dining', 1, 'content', $text('dining', 1));

foreach ([2 => ['Ember', 'media-start'], 3 => ['The Courtyard', 'media-end'], 4 => ['Cloud Bar', 'media-start']] as $i => [$name, $side]) {
    section('Dining - ' . $name, 'dining', $i, 'content', $split('dining', $i, $side, prose('dining', q('dining', 'heading', sec('dining', $i))[0])) + ['show_hours' => 1, 'hours' => one('dining', 'venue-card-hours', sec('dining', $i))]);
}

section('Dining - Private dining', 'dining', 5, 'cards', $heading('top', ['show_button' => 0] + $venue + ['columns' => 3, 'items' => venues('dining', 5)]));
section('Dining - From the kitchen', 'dining', 6, 'cards', $heading('aside', $slider + ['columns' => 3, 'items' => slides('dining', 6)]));

// Spa
section('Spa - Introduction', 'spa', 1, 'content', $text('spa', 1));
section('Spa - Slideshow', 'spa', 2, 'slideshow', $named + ['items' => tabs('spa', 2)]);
section('Spa - Treatments', 'spa', 3, 'cards', $heading('top', ['columns' => 3, 'card_style' => 'boxed', 'ratio' => '16x10', 'show_label' => 1, 'show_price' => 1, 'show_button' => 0, 'items' => rows(array_map(static fn ($n) => img('spa', $n) + ['label' => one('spa', 'label', $n), 'title' => one('spa', 'offer-card-title', $n), 'text' => one('spa', 'offer-card-text', $n), 'price' => one('spa', 'offer-card-price', $n)], q('spa', 'offer-card', sec('spa', 3))))]));
section('Spa - Facilities', 'spa', 4, 'list', $heading('aside', ['heading_sticky' => 1, 'item_style' => 'feature', 'columns' => 2, 'items' => parts('spa', 4, 'feature', $feature)]));
section('Spa - Weekly classes', 'spa', 5, 'list', $heading('top', ['item_style' => 'agenda', 'columns' => 4, 'items' => parts('spa', 5, 'agenda-item', $agenda)]), ['mod_desc' => '<p>' . one('spa', 'text-small', sec('spa', 5)) . '</p>']);
$cta('Spa - Banner', 'spa', 6);

// Experiences
section('Experiences - Introduction', 'experiences', 1, 'content', $text('experiences', 1), [], 'list');
section('Experiences - List', 'experiences', 2, 'cards', $heading('none', ['source' => 'articles', 'catid' => [$cat['exp']], 'count' => 0, 'ordering' => 'manual', 'featured' => 0, 'meta' => 'category, duration, price', 'button_label' => 'Discover', 'columns' => 3, 'ratio' => '16x10', 'title_style' => 'regular', 'meta_position' => 'above', 'show_meta' => 1, 'show_filter' => 1]), ['mod_btn_label' => ''], 'list');
section('Experiences - Slideshow', 'experiences', 3, 'slideshow', $named + ['items' => tabs('experiences', 3)], [], 'list');
section('Experiences - Little explorers', 'experiences', 4, 'content', $split('experiences', 4, 'media-end', prose('experiences', q('experiences', 'heading', sec('experiences', 4))[0])), [], 'list');
section('Experience page - More experiences', 'room-detail', 3, 'cards', $heading('top', ['ratio' => '16x10', 'title_style' => 'regular'] + $other($cat['exp'], 'duration, price')), ['mod_heading' => 'More of the island.', 'mod_btn_label' => 'All experiences', 'mod_btn_url' => 'index.php?Itemid=' . $item['experiences']], 'detail', [$item['experiences']]);

// Events
section('Events - Introduction', 'events', 1, 'content', $text('events', 1));
section('Events - Our spaces', 'events', 2, 'cards', $heading('aside', $slider + ['columns' => 2, 'items' => slides('events', 2)]));
$table = array_map(static fn ($tr) => implode(' | ', array_map('txt', array_filter(iterator_to_array($tr->childNodes), static fn ($n) => $n instanceof DOMElement))), iterator_to_array(page('events')->query('//table//tr')));
section('Events - Capacity', 'events', 3, 'table', $heading('aside', ['rows' => implode("\n", $table)]));
section('Events - Occasions', 'events', 4, 'list', $heading('top', ['item_style' => 'value', 'columns' => 2, 'items' => parts('events', 4, 'value', ['marker' => 'value-number', 'title' => 'value-title', 'text' => 'value-text'])]));
section('Events - Enquiry form', 'events', 5, 'contact', $heading('aside', ['contact_id' => $contact['events'], 'subject' => 'Event enquiry', 'submit_label' => 'Send enquiry']), ['mod_desc' => '<p>Our events team replies within one working day.<br><a href="mailto:events@example.com">events@example.com</a></p>', 'mod_btn_label' => '']);

// Offers
section('Offers - Packages', 'offers', 1, 'cards', $heading('top', ['source' => 'articles', 'catid' => [$cat['offers']], 'count' => 0, 'ordering' => 'manual', 'featured' => 0, 'button_label' => 'View offer', 'columns' => 3, 'card_style' => 'boxed', 'ratio' => '16x10', 'show_label' => 1, 'show_price' => 1, 'button_style' => 'btn-primary']), ['mod_btn_label' => ''], 'list');
section('Offers - Book direct', 'offers', 2, 'list', $heading('aside', ['item_style' => 'feature', 'columns' => 3, 'items' => parts('offers', 2, 'feature', $feature)]), [], 'list');
section('Offers - Terms', 'offers', 3, 'faq', $heading('aside', ['items' => rows(array_map(static fn ($r) => ['question' => $r[0], 'answer' => $r[1]], faq('offers', sec('offers', 3))))]));
section('Offer page - More offers', 'room-detail', 3, 'cards', $heading('top', ['ratio' => '16x10'] + $other($cat['offers'], 'price', 'View offer')), ['mod_heading' => 'More special offers.', 'mod_btn_label' => 'All offers', 'mod_btn_url' => 'index.php?Itemid=' . $item['offers'], 'bee_theme' => 'white'], 'detail', [$item['offers']]);

// Journal
section('Journal - Newsletter', 'blog', 3, 'content', ['arrangement' => 'center', 'show_newsletter' => 1], [], 'list');
section('Story page - Keep reading', 'blog-detail', 3, 'cards', $heading('top', $journal), ['mod_btn_url' => 'index.php?Itemid=' . $item['blog']], 'detail', [$item['blog']]);

// Gallery
$photos = rows(array_map(static fn ($n) => img('gallery', $n) + ['category' => ucfirst($n->getAttribute('data-category')), 'size' => str_contains($n->getAttribute('class'), 'is-wide') ? (str_contains($n->getAttribute('class'), 'is-tall') ? 'big' : 'wide') : (str_contains($n->getAttribute('class'), 'is-tall') ? 'tall' : '')], q('gallery', 'gallery-item')));
section('Gallery - Photos', 'gallery', 1, 'gallery', $heading('none', ['items' => $photos, 'columns' => 4]));
$cta('Gallery - Banner', 'gallery', 2);

// Contact
$blocks = rows([
    ['title' => 'Address', 'text' => "1 Coral Bay Road\nMaré Island"], ['title' => 'Reservation center', 'text' => "+1 202 555 0188\nstay@example.com"],
    ['title' => 'Events & weddings', 'text' => 'events@example.com'], ['title' => 'Reception · 24h', 'text' => "+1 202 555 0100\nhello@example.com"],
]);
section('Contact - Form', 'contact', 1, 'contact', $heading('top', ['contact_id' => $contact['contact'], 'subject' => 'Website enquiry', 'submit_label' => 'Send message', 'items' => $blocks]), ['mod_sub_heading' => 'Write to us', 'mod_heading' => 'Questions, requests or simply hello.', 'mod_btn_label' => '']);
section('Contact - Getting here', 'contact', 2, 'map', $heading('aside', ['address' => 'Baa Atoll, Maldives', 'zoom' => 11, 'items' => parts('contact', 2, 'direction-item', ['title' => 'direction-time', 'text' => 'direction-label'])]));
section('Contact - FAQ', 'contact', 3, 'faq', $heading('aside', ['items' => rows(array_map(static fn ($r) => ['question' => $r[0], 'answer' => $r[1]], faq('contact', sec('contact', 3))))]));

// Footer
$plain = ['prepare_content' => 0, 'layout' => '_:default'];
$js    = page('index');
module('Footer - Tagline', 'mod_custom', 'footer-brand', [], $plain, '<p class="br-statement mt-4">A barefoot sanctuary on the quiet coast of Maré Island.</p>');
flex('Footer - Newsletter', 'content', 'footer-news', [], ['mod_sub_heading' => 'Newsletter', 'mod_desc' => '<p>Receive seasonal stories, private offers and island news from Maré.</p>'], ['arrangement' => 'inline', 'show_newsletter' => 1]);
module('More about Maré', 'mod_menu', 'bottom-1', [], ['menutype' => 'footer', 'startLevel' => 1, 'endLevel' => 1, 'showAllChildren' => 0, 'layout' => '_:default'], '', 1);
module('Address', 'mod_custom', 'bottom-2', [], $plain, '<p>1 Coral Bay Road<br>Maré Island</p><p><a class="br-link" href="index.php?Itemid=' . $item['contact'] . '#location">View on map</a></p>', 1);
module('Reservation center', 'mod_custom', 'bottom-3', [], $plain, '<p><a href="tel:+12025550188">+1 202 555 0188</a></p><p><a href="mailto:stay@example.com">stay@example.com</a></p><p><a href="mailto:events@example.com">events@example.com</a></p>', 1);
module('Reception', 'mod_custom', 'bottom-4', [], $plain, '<p>Open 24 hours</p><p><a href="tel:+12025550100">+1 202 555 0100</a></p><p><a href="mailto:hello@example.com">hello@example.com</a></p>', 1);
module('Footer - Social', 'mod_custom', 'footer-end', [], $plain, '<div class="d-flex flex-wrap gap-4"><a href="https://www.instagram.com/">Instagram</a><a href="https://www.facebook.com/">Facebook</a><a href="https://www.whatsapp.com/">WhatsApp</a></div>');

// Core modules of the installation, not used here.
$db->setQuery('UPDATE #__modules SET published = 0 WHERE client_id = 0 AND id IN (1, 16, 17)')->execute();

/* ---- template style ---- */

$db->setQuery("UPDATE #__extensions SET element = 'bee_resort', name = 'bee_resort', package_id = 0 WHERE type = 'template' AND element IN ('bee_starter', 'bee_resort')")->execute();
$db->setQuery("UPDATE #__template_styles SET template = 'bee_resort', title = 'Bee Resort - Default' WHERE template IN ('bee_starter', 'bee_resort')")->execute();
$style  = $db->setQuery("SELECT id, params FROM #__template_styles WHERE template = 'bee_resort' ORDER BY id")->loadObject();
$font   = static fn (int ...$w) => json_encode(['family' => 'Hanken Grotesk', 'category' => 'sans-serif', 'weights' => $w]);
$colors = json_decode(file_get_contents(__DIR__ . '/palettes.json'), true);
$assign = [];

foreach (['index', 'about', 'vision', 'gallery', 'accommodations', 'offers', 'dining', 'spa', 'experiences', 'events', 'contact'] as $i => $p) {
    $assign['layout_assign' . $i] = ['menuitem' => (string) $item[$p], 'layout' => 'landing', 'sublayout' => ''];
}

$params = array_replace(json_decode($style->params, true), json_decode(file_get_contents(__DIR__ . '/style.json'), true), [
    'font_body' => $font(300, 400, 500, 600, 700), 'font_heading' => $font(200, 300, 600, 700), 'colors' => json_encode($colors), 'layout' => 'default', 'layout_assign' => $assign,
]);
$db->setQuery('UPDATE #__template_styles SET params = ' . $db->quote(json_encode($params, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) . ' WHERE id = ' . (int) $style->id)->execute();
$db->setQuery('UPDATE #__template_styles SET home = IF(id = ' . (int) $style->id . ", '1', '0') WHERE client_id = 0")->execute();

file_put_contents($log, json_encode($ids));

foreach (['_system', 'com_content', 'com_modules', 'com_menus', 'com_templates', 'mod_menu', 'com_fields', 'com_categories'] as $group) {
    Factory::getContainer()->get(\Joomla\CMS\Cache\CacheControllerFactoryInterface::class)->createCacheController('callback', ['defaultgroup' => $group])->clean($group);
}

echo json_encode(array_map('count', $ids)), PHP_EOL;
