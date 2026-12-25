<?php

/**
 * @package     Bee Framework
 * @license     GNU General Public License version 2 or later
 */

namespace Joomla\Plugin\System\Bee\Template;

use Joomla\CMS\Application\CMSApplicationInterface;
use Joomla\CMS\Document\HtmlDocument;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Layout\FileLayout;
use Joomla\CMS\Uri\Uri;
use Joomla\Plugin\System\Bee\Bee;
use Joomla\Plugin\System\Bee\Css\Compiler;
use Joomla\Plugin\System\Bee\Css\Sanitize;
use Joomla\Plugin\System\Bee\Feature\Addons;
use Joomla\Plugin\System\Bee\Feature\CustomCss;
use Joomla\Plugin\System\Bee\Feature\Menu;
use Joomla\Plugin\System\Bee\Feature\Optimizer;
use Joomla\Plugin\System\Bee\Feature\Sections;

\defined('_JEXEC') or die;

/**
 * Renders a Bee template, as in Bee 1: the active layout file (layouts/<name>.php) is the whole page and
 * builds it from blocks (layouts/blocks/<name>.php) and the sublayout of the menu item (layouts/sublayouts/).
 * These files receive it as $bee.
 */
final class Renderer
{
    private const NAME = '#^[a-z0-9][a-z0-9_-]*(/[a-z0-9][a-z0-9_-]*)?$#';

    private array $compiled = [];

    private string $layout = 'default';

    private string $sublayout = '';

    private array $positions = [];

    private ?array $menuItems = null;

    public function __construct(
        public readonly HtmlDocument $doc,
        public readonly CMSApplicationInterface $app,
        public readonly Theme $theme
    ) {
    }

    public function render(): string
    {
        $this->compiled = Compiler::get($this->theme);
        $this->resolveLayout();

        $this->app->getLanguage()->load('plg_system_bee', JPATH_PLUGINS . '/system/bee');
        $this->assets();

        return $this->page();
    }

    /* ------------------------------------------------------------------ */
    /*  Layout, blocks, sublayout                                          */
    /* ------------------------------------------------------------------ */

    public function layout(): string
    {
        return $this->layout;
    }

    /**
     * Layout of the page (and sublayout): assigned to the active menu item, else the style layout.
     */
    private function resolveLayout(): void
    {
        $layouts = $this->compiled['layouts'];
        $itemId  = $this->app->getInput()->getInt('Itemid', 0);
        $layout  = (string) $this->param('layout', 'default');

        foreach ((array) $this->param('layout_assign', []) as $row) {
            $row = (array) $row;

            if ($itemId && (int) ($row['menuitem'] ?? 0) === $itemId) {
                $layout          = (string) ($row['layout'] ?? '') ?: $layout;
                $this->sublayout = preg_match('/^[a-z][a-z0-9-]{0,40}$/', (string) ($row['sublayout'] ?? '')) ? (string) $row['sublayout'] : '';
                break;
            }
        }

        $this->layout = isset($layouts[$layout]) ? $layout : (string) array_key_first($layouts);
    }

    /**
     * The page: the active layout file, layouts/<name>.php (child template first).
     *
     * A layout that fails at run time (an edit gone wrong) must not blank the site: the error is
     * logged (and shown with debug on) and the "default" layout is used instead.
     */
    private function page(): string
    {
        try {
            return $this->partial($this->layout);
        } catch (\Throwable $e) {
            \Joomla\CMS\Log\Log::add('Bee layout "' . $this->layout . '": ' . $e->getMessage(), \Joomla\CMS\Log\Log::ERROR, 'bee');

            $note = \JDEBUG ? '<!-- Bee: layouts/' . htmlspecialchars($this->layout) . '.php failed: ' . htmlspecialchars($e->getMessage()) . ' -->' : '';

            if ($this->layout === 'default') {
                return $note . '<!DOCTYPE html><html><head><jdoc:include type="metas" /><jdoc:include type="styles" /><jdoc:include type="scripts" /></head>'
                    . '<body><main class="container py-5"><jdoc:include type="message" /><jdoc:include type="component" /></main></body></html>';
            }

            $this->layout = 'default';

            return $this->page() . $note;
        }
    }

    /**
     * A block: layouts/blocks/<name>.php (child template first), e.g. block('header'), block('mainbody/mainbody-full').
     */
    public function block(string $name): string
    {
        return preg_match(self::NAME, $name) ? $this->partial('blocks/' . $name) : '';
    }

    /**
     * The sublayout assigned to the menu item (Layouts tab), '' when none: in a layout,
     *     echo $bee->sublayout() ?: $bee->block('mainbody');
     */
    public function sublayout(): string
    {
        return $this->sublayout !== '' ? $this->partial('sublayouts/' . $this->sublayout) : '';
    }

    public function skipLink(): string
    {
        return '<a class="bee-skip visually-hidden-focusable" href="#bee-content">' . $this->e(\Joomla\CMS\Language\Text::_('PLG_SYSTEM_BEE_SKIP_TO_CONTENT')) . '</a>';
    }

    /**
     * Includes templates/<tpl>/layouts/<name>.php (child template first).
     */
    public function partial(string $name, array $vars = []): string
    {
        $file = $this->theme->find('layouts/' . $name . '.php');

        if (!$file) {
            return \JDEBUG ? '<!-- Bee: layouts/' . htmlspecialchars($name) . '.php not found -->' : '';
        }

        $vars['bee'] = $this;

        return (static function (string $__file, array $__vars): string {
            extract($__vars, EXTR_SKIP);
            $__level = ob_get_level();
            ob_start();

            try {
                include $__file;
            } catch (\Throwable $e) {
                // Drop the half-rendered output, then let the caller decide.
                while (ob_get_level() > $__level) {
                    ob_end_clean();
                }

                throw $e;
            }

            return (string) ob_get_clean();
        })($file, $vars);
    }

    /* ------------------------------------------------------------------ */
    /*  Positions                                                          */
    /* ------------------------------------------------------------------ */

    public function has(string ...$positions): bool
    {
        foreach ($positions as $position) {
            if (!isset($this->positions[$position])) {
                $this->positions[$position] = $position === 'component' || $this->doc->countModules($position) > 0;
            }

            if ($this->positions[$position]) {
                return true;
            }
        }

        return false;
    }

    public function modules(string $position, string $style = 'bee'): string
    {
        if ($position === 'component') {
            return $this->component();
        }

        return $this->has($position)
            ? '<jdoc:include type="modules" name="' . $position . '" style="' . $style . '" />'
            : '';
    }

    public function component(): string
    {
        return '<jdoc:include type="message" /><jdoc:include type="component" />';
    }

    /* ------------------------------------------------------------------ */
    /*  Elements                                                           */
    /* ------------------------------------------------------------------ */

    /**
     * Logo of the header; $offcanvas: the copy at the top of the offcanvas panel (no slogan, images loaded lazily).
     */
    public function logo(bool $offcanvas = false): string
    {
        $image = $this->mediaUrl($this->param('logo_image', ''));

        // A logo image replaces the text logo (site name + slogan); no image => text logo.
        return $this->element('logo', [
            'offcanvas' => $offcanvas,
            'type'      => $image !== '' ? 'image' : 'text',
            'image'     => $image,
            'imageDark' => $this->mediaUrl($this->param('logo_image_dark', '')),
            'mobile'    => $this->mediaUrl($this->param('logo_mobile', '')),
            'text'      => $this->param('logo_text', '') ?: $this->app->get('sitename'),
            'slogan'    => $this->param('logo_slogan', ''),
            'home'      => Uri::base(true) . '/',
        ]);
    }

    /**
     * Main navigation: the first menu module of the "mainmenu" position.
     */
    public function menu(string $variant = 'bar'): string
    {
        if ($this->menuItems === null) {
            $this->menuItems = Menu::items($this->app, $this->compiled['mega'] ?? null);

            if ($this->menuItems) {
                $this->doc->getWebAssetManager()->useScript('plg_system_bee.runtime');
            }
        }

        if (!$this->menuItems) {
            return '';
        }

        return $this->element('nav', [
            'items'   => $this->menuItems,
            'variant' => $variant,
            'trigger' => $this->param('nav_trigger', 'hover') === 'click' ? 'click' : 'hover',
        ]);
    }

    /**
     * A module by id (mega menu cell), with the given chrome. '' when it is not published on this page.
     */
    public function moduleById(int $id, string $style = 'bee'): string
    {
        $module = \Joomla\CMS\Helper\ModuleHelper::getModuleById((string) $id);

        if (empty($module->id) || empty($module->module)) {
            return '';
        }

        return \Joomla\CMS\Helper\ModuleHelper::renderModule($module, ['style' => $style]);
    }

    /**
     * Module positions of the offcanvas, top to bottom. "offcanvas" is the position of Bee 1.x, still shown
     * under the menu so its modules are not lost.
     */
    private const OFFCANVAS_POSITIONS = ['off-canvas-top', 'off-canvas', 'offcanvas', 'off-canvas-bot'];

    public function hasOffcanvas(): bool
    {
        if ($this->menuItems === null) {
            $this->menu();
        }

        if ($this->menuItems) {
            return true;
        }

        foreach (self::OFFCANVAS_POSITIONS as $position) {
            if ($this->has($position)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Offcanvas panel (Navigation tab): side (left / right), effect (overlay / push / reveal; CSS of
     * Css\Generator::offcanvas()), sub menus (accordion / drilldown / always open; drilldown in runtime.js).
     */
    public function offcanvas(): string
    {
        if (!$this->hasOffcanvas()) {
            return '';
        }

        $this->doc->getWebAssetManager()->useScript('plg_system_bee.runtime');

        $submenu = (string) $this->param('offcanvas_submenu', 'accordion');

        return $this->element('offcanvas', [
            'logo'    => $this->logo(true),
            'side'    => $this->param('offcanvas_side', 'end') === 'start' ? 'left' : 'right',
            'effect'  => \in_array($this->param('offcanvas_effect', 'overlay'), ['push', 'reveal'], true) ? $this->param('offcanvas_effect') : 'overlay',
            'submenu' => \in_array($submenu, ['drilldown', 'open'], true) ? $submenu : 'accordion',
            'top'     => $this->modules('off-canvas-top'),
            'menu'    => $this->menu('stack'),
            'modules' => $this->modules('off-canvas') . $this->modules('offcanvas'),
            'bottom'  => $this->modules('off-canvas-bot'),
        ]);
    }

    public function offcanvasToggle(): string
    {
        return $this->hasOffcanvas() ? $this->element('offcanvas-toggle') : '';
    }

    public function schemeToggle(): string
    {
        return $this->darkMode() ? $this->element('scheme-toggle') : '';
    }

    /**
     * Light / dark: on when the "Switch button" (Other Settings) is on.
     */
    private function darkMode(): bool
    {
        return (bool) $this->param('scheme_toggle', 1);
    }

    /**
     * Scheme of a first visit: light, dark or auto (device setting).
     */
    private function schemeDefault(): string
    {
        $value = (string) $this->param('scheme_default', 'light');

        return \in_array($value, ['light', 'dark', 'auto'], true) ? $value : 'light';
    }

    public function backToTop(): string
    {
        if (!$this->param('back_to_top', 1)) {
            return '';
        }

        $this->doc->getWebAssetManager()->useScript('plg_system_bee.runtime');

        return $this->element('back-to-top');
    }

    /**
     * Renders plugins/system/bee/layouts/bee/<name>.php, overridable in templates/<tpl>/html/layouts/bee/.
     */
    public function element(string $name, array $data = []): string
    {
        $layout = new FileLayout('bee.' . $name, JPATH_PLUGINS . '/system/bee/layouts');

        return $layout->render($data + ['bee' => $this]);
    }

    /* ------------------------------------------------------------------ */
    /*  Document                                                           */
    /* ------------------------------------------------------------------ */

    public function htmlAttrs(): string
    {
        $attrs = [
            'lang' => $this->doc->language,
            'dir'  => $this->doc->direction,
        ];

        // Light unless the switch is on: then the default scheme (Other Settings), and the visitor's saved choice
        // or the device setting ("auto") is applied before the first paint (inline script, assets()).
        $default = $this->darkMode() ? $this->schemeDefault() : 'light';

        $attrs['data-bee-scheme'] = $default === 'dark' ? 'dark' : 'light';

        if ($this->darkMode()) {
            $attrs['data-bee-default'] = $default;
        }

        $attrs['data-bs-theme'] = $attrs['data-bee-scheme'];

        return $this->attrs($attrs);
    }

    public function bodyClass(): string
    {
        $input   = $this->app->getInput();
        $menu    = $this->app->getMenu()->getActive();
        $classes = [
            'bee-body',
            'layout-' . $this->layout,
            'option-' . str_replace('_', '-', $input->getCmd('option', '')),
            'view-' . $input->getCmd('view', ''),
            $menu ? 'itemid-' . $menu->id : '',
            $menu ? Sanitize::classes($menu->getParams()->get('pageclass_sfx', '')) : '',
            $this->param('header_sticky', 1) ? 'has-sticky-header' : '',
            $this->headerOverlay() ? 'has-header-overlay' : '',
            'nav-bp-' . (\in_array($this->param('nav_breakpoint', 'lg'), ['md', 'lg', 'xl'], true) ? $this->param('nav_breakpoint', 'lg') : 'lg'),
        ];

        return htmlspecialchars(implode(' ', array_filter($classes)), ENT_QUOTES, 'UTF-8');
    }

    /**
     * Header laid over the first section (Other Settings): on every page, or on the home page only.
     */
    public function headerOverlay(): bool
    {
        $mode = (string) $this->param('header_overlay', '');

        if ($mode === 'all') {
            return true;
        }

        if ($mode !== 'home') {
            return false;
        }

        $menu    = $this->app->getMenu();
        $active  = $menu->getActive();
        $default = $menu->getDefault($this->app->getLanguage()->getTag()) ?: $menu->getDefault();

        return $active !== null && $default !== null && (int) $active->id === (int) $default->id;
    }

    /**
     * Page heading of the masthead, set on the active menu item (tab Page Display):
     * ['title', 'desc' (safe HTML), 'color' (#hex or ''), 'image' (URL or '')], null when none of the
     * description, background color and background image is set. The title is the Page Heading, else the
     * menu item title.
     */
    public function pageHeading(): ?array
    {
        $active = $this->app->getMenu()->getActive();

        if (!$active) {
            return null;
        }

        $params = $active->getParams();
        $desc   = trim((string) $params->get('bee_masthead_desc', ''));
        $color  = Sanitize::color($params->get('bee_masthead_bg', ''));
        $image  = trim((string) $params->get('bee_masthead_image', ''));

        if ($desc === '' && $color === '' && $image === '') {
            return null;
        }

        if ($image !== '') {
            $image = HTMLHelper::_('cleanImageURL', $image)->url;

            if (!preg_match('#^(https?:)?//#i', $image)) {
                $image = Uri::root(true) . '/' . ltrim($image, '/');
            }
        }

        return [
            'title' => trim((string) $params->get('page_heading', '')) ?: (string) $active->title,
            'desc'  => $desc,
            'color' => $color,
            'image' => $image,
        ];
    }

    public function code(string $where): string
    {
        return (string) $this->param('code_' . $where, '');
    }

    public function param(string $key, $default = null)
    {
        return $this->theme->params->get($key, $default);
    }

    public function e($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }

    private function attrs(array $attrs): string
    {
        $out = [];

        foreach ($attrs as $name => $value) {
            $out[] = $name . '="' . $this->e($value) . '"';
        }

        return implode(' ', $out);
    }

    private function mediaUrl($value): string
    {
        $value = HTMLHelper::_('cleanImageURL', (string) $value)->url ?? '';

        if ($value === '' || preg_match('#^(https?:)?//#', $value)) {
            return $value;
        }

        return Uri::root(true) . '/' . ltrim($value, '/');
    }

    /**
     * Registers the assets of the page through the Web Asset Manager.
     */
    private function assets(): void
    {
        $wa   = $this->doc->getWebAssetManager();
        $root = 'template.' . $this->theme->root();

        Bee::assets($wa);

        $this->doc->setMetaData('viewport', 'width=device-width, initial-scale=1');

        // jQuery of Joomla for older extensions (Performance tab), off by default; no noConflict, so $ works.
        $jquery = (string) $this->param('load_jquery', '');

        if (\in_array($jquery, ['jquery', 'migrate'], true)) {
            $wa->useScript($jquery === 'migrate' ? 'jquery-migrate' : 'jquery');
        }

        // Add-ons (Advanced Settings > Add-ons): before the template CSS, so the template styles over them.
        Addons::load($this->theme, $wa);

        // Extra classes of the layout sections (Layout tab), added once the page is rendered.
        Sections::enable($this->theme);

        if ($wa->assetExists('style', $root)) {
            $wa->useStyle($root);
        }

        if ($wa->assetExists('script', $root)) {
            $wa->useScript($root);
        }

        $wa->registerAndUseStyle(
            'bee.style',
            // Site-relative path: the asset manager resolves it against JPATH_ROOT.
            $this->compiled['css'],
            ['version' => $this->compiled['hash']],
            [],
            $wa->assetExists('style', $root) ? [$root] : []
        );

        // Custom CSS (custom/css/custom.css), after the template and the style CSS; version: the file date.
        $custom = CustomCss::file($this->theme->name);

        if (is_file($custom)) {
            $wa->registerAndUseStyle('bee.custom', CustomCss::relative($this->theme->name), ['version' => (string) filemtime($custom)], [], ['bee.style']);
        }

        // Google Fonts: from Google (preconnect), or the copy served by the site (Performance tab).
        if ($this->compiled['fonts']) {
            $remote = str_starts_with($this->compiled['fonts'], 'https://');

            if ($remote) {
                $this->doc->addHeadLink('https://fonts.googleapis.com', 'preconnect');
                $this->doc->addHeadLink('https://fonts.gstatic.com', 'preconnect', 'rel', ['crossorigin' => '']);
            }

            $wa->registerAndUseStyle('bee.fonts', $this->compiled['fonts'], ['version' => $remote ? false : $this->compiled['hash']]);
        }

        $this->icons();

        // Header over the first section: runtime.js measures the header (--bee-header-h).
        if ($this->headerOverlay()) {
            $wa->useScript('plg_system_bee.runtime');
        }

        // Joomla's Font Awesome, as in Cassiopeia (Performance tab: on by default), loaded without blocking the first paint
        // (runtime.js turns rel="lazy-stylesheet" into a stylesheet).
        if ($this->param('load_fontawesome', 1) && $wa->assetExists('style', 'fontawesome')) {
            $wa->useStyle('fontawesome');
            $wa->getAsset('style', 'fontawesome')->setAttribute('rel', 'lazy-stylesheet');
            $wa->useScript('plg_system_bee.runtime');
        }

        // Optimize CSS / JS (Performance tab), off with debug on: run by the plugin on onAfterRender.
        if (!\JDEBUG) {
            Optimizer::enable(
                (bool) $this->param('optimize_css', 0),
                Optimizer::list((string) $this->param('css_excluded', 'tinymce')),
                (bool) $this->param('optimize_js', 0),
                Optimizer::list((string) $this->param('js_excluded', 'tinymce'))
            );
        }

        if ($this->darkMode()) {
            // Tiny blocking script: applies the saved / OS scheme before the first paint (no flash).
            $wa->addInlineScript(
                "(function(d){var s;try{s=localStorage.getItem('bee-scheme')}catch(e){}"
                . "if(s!=='light'&&s!=='dark'){s=d.dataset.beeDefault==='auto'?(matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light'):d.dataset.beeScheme}"
                . "d.dataset.beeScheme=s;d.dataset.bsTheme=s})(document.documentElement);",
                ['name' => 'bee.scheme'],
                [],
                []
            );
            $wa->useScript('plg_system_bee.runtime');
        }
    }

    /**
     * Favicon and touch icon (Logo tab). Nothing is added when empty: the browser asks /favicon.ico.
     */
    private function icons(): void
    {
        $types = ['svg' => 'image/svg+xml', 'png' => 'image/png', 'ico' => 'image/vnd.microsoft.icon', 'webp' => 'image/webp', 'gif' => 'image/gif', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg'];

        if ($favicon = $this->mediaUrl($this->param('favicon', ''))) {
            $ext = strtolower(pathinfo(parse_url($favicon, PHP_URL_PATH) ?: '', PATHINFO_EXTENSION));
            $this->doc->addHeadLink($favicon, 'icon', 'rel', ['type' => $types[$ext] ?? 'image/png']);
        }

        if ($touch = $this->mediaUrl($this->param('touch_icon', ''))) {
            $this->doc->addHeadLink($touch, 'apple-touch-icon', 'rel', ['sizes' => '180x180']);
        }
    }
}
