<?php

/**
 * @package     Bee Framework
 * @license     GNU General Public License version 2 or later
 */

namespace Joomla\Plugin\System\Bee\Css;

use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/**
 * Template style params => CSS custom properties.
 *
 * The template CSS (compiled from SCSS during development) only consumes --bee-* variables;
 * this class outputs their values. Nothing is compiled from SCSS at runtime.
 */
final class Generator
{
    public const SCHEMES = ['light', 'dark'];

    public const HEADINGS = ['h1', 'h2', 'h3', 'h4', 'h5', 'h6'];

    private const FALLBACK = [
        'serif'     => 'Georgia, "Times New Roman", serif',
        'monospace' => 'ui-monospace, SFMono-Regular, Menlo, Consolas, monospace',
        'default'   => 'system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif',
    ];

    /** Upper limit of colors a user can add in the Colors tab. */
    public const MAX_CUSTOM = 8;

    private const CUSTOM_SLOTS = ['custom-1', 'custom-2', 'custom-3', 'custom-4'];

    /** Upper limit of palettes a user can add next to Light and Dark. */
    public const MAX_PALETTES = 12;

    private array $fonts = [];

    public function __construct(private readonly array $manifest, private readonly Registry $params)
    {
    }

    public function css(): string
    {
        $root = array_merge($this->typography(), $this->elements());
        $out  = [];

        // Site palette (Light unless another palette is chosen) + the roles pointing into the palette.
        $out[] = ':root{' . $this->declarations(array_merge($this->tokens($this->mainPalette()), $root)) . '}';
        $out[] = ':root,[data-bee-palette]{' . $this->declarations($this->roles()) . '}';

        // Dark palette only when visitors can switch to it (Other Settings > Switch button).
        if ($this->params->get('scheme_toggle', 1)) {
            $out[] = '[data-bee-scheme="dark"]{color-scheme:dark;' . $this->declarations($this->tokens('dark')) . '}';
        }

        // Palettes applied to sections / elements: user palettes always, Light / Dark only when a section uses them.
        foreach ($this->appliedPalettes() as $id => $scheme) {
            $out[] = '[data-bee-palette="' . $id . '"]{color-scheme:' . $scheme . ';' . $this->declarations($this->tokens($id)) . '}';
        }

        if ($touch = $this->touch()) {
            $out[] = $touch;
        }

        if ($page = $this->pageBackground()) {
            $out[] = $page;
        }

        if ($header = $this->header()) {
            $out[] = $header;
        }

        $out[] = $this->offcanvas();

        $out[] = $this->utilities();

        // Custom CSS: its own file, templates/<template>/custom/css/custom.css (Feature\CustomCss).

        return "/* Bee Framework - generated, do not edit */\n" . implode("\n", $out) . "\n";
    }

    /**
     * Google Fonts stylesheet URL for the fonts used by the style, or ''.
     */
    public function fontsUrl(): string
    {
        if (!$this->fonts) {
            $this->typography();
        }

        if (!$this->fonts) {
            return '';
        }

        $families = [];

        foreach ($this->fonts as $family => $weights) {
            $weights = array_unique($weights);
            sort($weights);
            $families[] = 'family=' . str_replace(' ', '+', $family) . ':wght@' . implode(';', $weights);
        }

        return 'https://fonts.googleapis.com/css2?' . implode('&', $families) . '&display=swap';
    }

    /**
     * Palette of a scheme: template defaults (bee.json) overridden by the style.
     */
    private function tokens(string $palette): array
    {
        $vars = [];

        foreach ($this->baseTokenNames() as $name) {
            $this->putColor($vars, $name, $this->value($palette, $name));
        }

        // Custom color slots: "on-<name>" defaults to a readable contrast color.
        foreach ($this->customNames() as $name) {
            $value = $this->value($palette, $name);

            if ($value === '') {
                continue;
            }

            $this->putColor($vars, $name, $value);
            $this->putColor($vars, 'on-' . $name, $this->saved($palette, 'on-' . $name) ?: self::contrast($value));
        }

        return $vars;
    }

    /**
     * Value of a color in a palette: saved in the style, else inherited
     * (user palette -> the palette it was created from; Light / Dark -> bee.json; custom color without a Dark value -> Light).
     */
    private function value(string $palette, string $name): string
    {
        $saved = $this->saved($palette, $name);

        if ($saved !== '') {
            return $saved;
        }

        $palettes = $this->palettes();

        if (isset($palettes[$palette])) {
            return $this->value($palettes[$palette]['base'], $name);
        }

        $default = Sanitize::color(((array) ($this->manifest['colors'][$palette] ?? []))[$name] ?? '');

        // A custom color without a Dark value in bee.json follows its Light value.
        if ($default === '' && $palette !== 'light' && \in_array($name, $this->customNames(), true)) {
            return $this->value('light', $name);
        }

        return $default;
    }

    private function saved(string $palette, string $name): string
    {
        return Sanitize::color(((array) ($this->colors()['schemes'][$palette] ?? []))[$name] ?? '');
    }

    /**
     * Palettes created in the Colors tab: id => [name, base (light|dark)].
     */
    public function palettes(): array
    {
        $out = [];

        foreach ((array) ($this->colors()['palettes'] ?? []) as $palette) {
            $palette = (array) $palette;
            $id      = strtolower((string) ($palette['id'] ?? ''));
            $base    = (string) ($palette['base'] ?? 'light');

            if (!preg_match('/^[a-z][a-z0-9-]{0,30}$/', $id) || \in_array($id, self::SCHEMES, true) || isset($out[$id])) {
                continue;
            }

            $out[$id] = [
                'name' => trim(strip_tags((string) ($palette['name'] ?? ''))) ?: ucfirst($id),
                'base' => \in_array($base, self::SCHEMES, true) ? $base : 'light',
            ];

            if (\count($out) >= self::MAX_PALETTES) {
                break;
            }
        }

        return $out;
    }

    /**
     * Palette used by :root - "light" or a user palette.
     */
    private function mainPalette(): string
    {
        $main = (string) ($this->colors()['main'] ?? 'light');

        return isset($this->palettes()[$main]) ? $main : 'light';
    }

    /**
     * Palettes that need a [data-bee-palette] rule: id => color-scheme.
     */
    private function appliedPalettes(): array
    {
        $out = [];

        foreach ($this->palettes() as $id => $palette) {
            $out[$id] = $palette['base'];
        }

        $sections = json_decode((string) $this->params->get('sections', ''), true) ?: [];

        foreach ((array) $sections as $settings) {
            $palette = (string) (((array) $settings)['palette'] ?? '');

            if (\in_array($palette, self::SCHEMES, true)) {
                $out[$palette] = $palette;
            }
        }

        return $out;
    }

    private function putColor(array &$vars, string $name, string $value): void
    {
        if ($value !== '') {
            $vars['--bee-' . $name]          = $value;
            $vars['--bee-' . $name . '-rgb'] = Sanitize::rgb($value);
        }
    }

    /**
     * Black or white, whichever reads better on the given color (WCAG relative luminance).
     */
    public static function contrast(string $color): string
    {
        $rgb = array_map('intval', explode(',', Sanitize::rgb($color)));

        if (\count($rgb) !== 3) {
            return '#ffffff';
        }

        $lum = 0;

        foreach ([0.2126, 0.7152, 0.0722] as $i => $weight) {
            $c    = $rgb[$i] / 255;
            $lum += $weight * ($c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4);
        }

        // Contrast against white vs against near-black (#151413).
        return (1.05 / ($lum + 0.05)) >= (($lum + 0.05) / 0.0569) ? '#ffffff' : '#151413';
    }

    /**
     * Page background (Site Settings > Other Settings): an image and its options, on <body>. Its color is the
     * page background of the Colors tab.
     * Sections without a background of their own let it show.
     */
    private function pageBackground(): string
    {
        $p     = $this->params;
        $image = trim((string) $p->get('page_bg_image', ''));
        $props = [];

        // Media field value: "images/bg.jpg#joomlaImage://local-images/bg.jpg?width=...", or a full URL.
        $image = str_replace(' ', '%20', preg_replace('/#.*$/', '', $image));

        if ($image !== '' && !preg_match('/["\'()\\\\\s<>]/', $image)) {
            $url   = preg_match('#^(https?:)?//#', $image) ? $image : \Joomla\CMS\Uri\Uri::root(true) . '/' . ltrim($image, '/');
            $pick  = static fn (string $key, array $allowed, string $default) => \in_array((string) $p->get($key, $default), $allowed, true) ? (string) $p->get($key, $default) : $default;
            $size  = $pick('page_bg_size', ['cover', 'contain', 'width', 'auto'], 'cover');
            $fixed = $pick('page_bg_attachment', ['scroll', 'fixed'], 'scroll') === 'fixed';

            $props[] = 'background-image:url("' . $url . '")';
            $props[] = 'background-size:' . ($size === 'width' ? '100% auto' : $size);
            $props[] = 'background-position:' . $pick('page_bg_position', ['left top', 'center top', 'right top', 'left center', 'center center', 'right center', 'left bottom', 'center bottom', 'right bottom'], 'center center');
            $props[] = 'background-repeat:' . $pick('page_bg_repeat', ['no-repeat', 'repeat', 'repeat-x', 'repeat-y'], 'no-repeat');
            $props[] = 'background-attachment:' . ($fixed ? 'fixed' : 'scroll');
        }

        if (!$props) {
            return '';
        }

        // A fixed background does not work on phones / tablets (and repaints on every scroll): scroll there.
        $css = 'body{' . implode(';', $props) . '}';

        return isset($fixed) && $fixed ? $css . '@media (hover:none),(max-width:991.98px){body{background-attachment:scroll}}' : $css;
    }

    /**
     * Utility classes of the palette and the spacing scale, written here so they follow bee.json and the
     * custom colors without a recompile. Section settings (Layout tab) are these classes too (Feature\Sections).
     *
     *     .bg-<color>            background (and --bee-section-bg)
     *     .text-<color>          text and headings, the element and what is inside
     *     .link-color-<color>    links inside (also the footer menus)
     *     .link-hover-<color>    links inside, on hover
     *     .pt-<step> .pb-<step> .py-<step>   padding top / bottom / both: none, 3xs, 2xs, xs, sm, md, lg, xl
     *     .btn-<custom>          buttons in a custom color
     *     .section-fluid / .section-flush    the .container inside: full width with / without the gutters
     *     .min-vh-50 / -75 / -100 + .section-center   min height of the viewport, content centered
     *     .hide-mobile / .hide-desktop       hidden below / from 992px
     *     .has-bg-image          background image of --bee-section-image (cover, centered, no repeat)
     *     .bg-size-contain / -auto, .bg-pos-<top|bottom|left|right|top-left|...>, .bg-repeat / -x / -y, .bg-fixed
     *                            how .has-bg-image is drawn (fixed: scroll on touch screens and below 992px)
     *
     * <color>: a palette name of the Colors tab (primary, on-primary, base-200, custom-1...).
     * Bootstrap's own .bg-primary / .text-primary are replaced by the same color; its .link-primary is
     * left alone (it colors the element itself, hence .link-color-*).
     */
    private function utilities(): string
    {
        $css = '';
        $imp = static function (array $vars): string {
            $out = '';

            foreach ($vars as $name => $value) {
                $out .= $name . ':' . $value . '!important;';
            }

            return $out;
        };

        foreach ($this->tokenNames() as $n) {
            $c   = 'var(--bee-' . $n . ')';
            $rgb = 'var(--bee-' . $n . '-rgb)';

            $css .= '.bg-' . $n . '{' . $imp(['--bee-section-bg' => $c, 'background-color' => $c]) . '}';
            $css .= '.text-' . $n . '{' . $imp([
                '--bee-body-color' => $c, '--bee-body-color-rgb' => $rgb, '--bee-heading-color' => $c, '--bee-section-color' => $c,
                '--bs-body-color' => $c, '--bs-body-color-rgb' => $rgb, '--bs-heading-color' => $c, 'color' => $c,
            ]) . '}';

            foreach (['link-color' => 'link-color', 'link-hover' => 'link-hover-color'] as $class => $role) {
                $css .= '.' . $class . '-' . $n . '{' . $imp([
                    '--bee-' . $role => $c, '--bee-' . $role . '-rgb' => $rgb,
                    '--bs-' . $role => $c, '--bs-' . $role . '-rgb' => $rgb,
                    '--bee-footer-' . $role => $c, '--bee-footer-' . $role . '-rgb' => $rgb,
                ]) . '}';
            }
        }

        foreach ($this->customNames() as $n) {
            $c   = 'var(--bee-' . $n . ')';
            $on  = 'var(--bee-on-' . $n . ')';
            $css .= '.bee-bg-' . $n . '{background-color:' . $c . '!important;color:' . $on . '!important}'
                . '.bee-text-' . $n . '{color:' . $c . '!important}'
                . '.bee-border-' . $n . ',.border-' . $n . '{border-color:' . $c . '!important}'
                . '.btn-' . $n . '{--bs-btn-bg:' . $c . ';--bs-btn-border-color:' . $c . ';--bs-btn-color:' . $on
                . ';--bs-btn-hover-bg:color-mix(in srgb,' . $c . ' 86%,' . $on . ');--bs-btn-hover-border-color:var(--bs-btn-hover-bg);--bs-btn-hover-color:' . $on
                . ';--bs-btn-active-bg:color-mix(in srgb,' . $c . ' 78%,' . $on . ');--bs-btn-active-border-color:var(--bs-btn-active-bg);--bs-btn-active-color:' . $on . '}';
        }

        foreach (array_keys(Scale::space($this->manifest)) as $step) {
            $v    = 'var(--bee-space-' . $step . ')!important';
            $css .= '.pt-' . $step . '{padding-top:' . $v . '}.pb-' . $step . '{padding-bottom:' . $v . '}.py-' . $step . '{padding-top:' . $v . ';padding-bottom:' . $v . '}';
        }

        // Section settings (Layout tab, gear of a section): width of the container inside, min height (content
        // centered), hidden below / from the lg breakpoint, background image (Feature\Sections sets the variable).
        $css .= '.section-fluid .container{max-width:none}'
            . '.section-flush .container{max-width:none;padding-inline:0}'
            . '.min-vh-50{min-height:50vh!important}.min-vh-75{min-height:75vh!important}.min-vh-100{min-height:100vh!important}'
            . '.section-center{display:flex;flex-direction:column;justify-content:center}'
            . '.section-center>*{width:100%}'
            . '@media (max-width:991.98px){.hide-mobile{display:none!important}}'
            . '@media (min-width:992px){.hide-desktop{display:none!important}}'
            . '.has-bg-image{background-image:var(--bee-section-image)!important;background-size:var(--bee-bg-size,cover)!important;background-position:var(--bee-bg-position,center)!important;background-repeat:var(--bee-bg-repeat,no-repeat)!important;background-attachment:var(--bee-bg-attachment,scroll)!important}'
            . '.bg-size-contain{--bee-bg-size:contain}.bg-size-auto{--bee-bg-size:auto}'
            . '.bg-pos-top{--bee-bg-position:center top}.bg-pos-bottom{--bee-bg-position:center bottom}'
            . '.bg-pos-left{--bee-bg-position:left center}.bg-pos-right{--bee-bg-position:right center}'
            . '.bg-pos-top-left{--bee-bg-position:left top}.bg-pos-top-right{--bee-bg-position:right top}'
            . '.bg-pos-bottom-left{--bee-bg-position:left bottom}.bg-pos-bottom-right{--bee-bg-position:right bottom}'
            . '.bg-repeat{--bee-bg-repeat:repeat}.bg-repeat-x{--bee-bg-repeat:repeat-x}.bg-repeat-y{--bee-bg-repeat:repeat-y}'
            // fixed is not supported by iOS (the image is drawn at the size of the page): scroll there
            . '.bg-fixed{--bee-bg-attachment:fixed}@media (hover:none),(max-width:991.98px){.bg-fixed{--bee-bg-attachment:scroll}}';

        return "/* Utilities: colors, spacing, sections */\n" . $css;
    }

    /**
     * Header and navigation rules that depend on settings: logo height below the mobile menu breakpoint (Logo tab),
     * header laid over the first section (Other Settings; body.has-header-overlay, --bee-header-h measured by
     * runtime.js).
     */
    private function header(): string
    {
        $css = '';
        $bp  = ['md' => 768, 'lg' => 992, 'xl' => 1200][(string) $this->params->get('nav_breakpoint', 'lg')] ?? 992;

        if (($mobile = Sanitize::size($this->params->get('logo_height_mobile'))) !== '') {
            $css .= '@media (max-width:' . ($bp - .02) . 'px){:root{--bee-logo-height:' . $mobile . '}}';
        }

        if ((string) $this->params->get('header_overlay', '') !== '') {
            $css .= '.has-header-overlay .bee-header{--bee-section-bg:transparent;position:relative;margin-bottom:calc(-1 * var(--bee-header-h, 4.5rem));background:transparent!important;border-bottom-color:transparent;transition:background-color .2s,box-shadow .2s,border-color .2s}'
                . '.has-header-overlay.has-sticky-header .bee-header{position:sticky}'
                . '.has-header-overlay .bee-header.is-stuck{--bee-section-bg:var(--bee-header-bg);background:var(--bee-header-bg)!important;border-bottom-color:var(--bs-border-color)}';
        }

        return $css;
    }

    /**
     * Offcanvas panel (Navigation tab; markup: layouts/bee/offcanvas.php, behaviour: runtime.js).
     *
     * - Width: never wider than the screen.
     * - Side: left or right of the screen, whatever the language direction.
     * - Effect: overlay (the panel slides over the page), push (the panel slides in, the page moves aside with it),
     *   reveal (the page moves aside and uncovers the panel, which stays in place). The page is .bee-page, moved by
     *   --bee-offcanvas-w (panel width, measured by runtime.js) while html has .is-offcanvas-open.
     * - Sub menus: accordion (base styles of _nav.scss), drilldown (each sub menu is a panel that slides over the
     *   menu, with a Back button added by runtime.js), open (every sub menu shown, no arrow).
     */
    private function offcanvas(): string
    {
        $p      = $this->params;
        $left   = (string) $p->get('offcanvas_side', 'end') === 'start';
        $effect = (string) $p->get('offcanvas_effect', 'overlay');
        $width  = (string) $p->get('offcanvas_width', '');
        $o      = '.bee-offcanvas';
        $ease   = '.3s cubic-bezier(.4,0,.2,1)';
        $css    = '';

        if ($width === 'full') {
            $css .= $o . '{--w:100vw}';
        } elseif (\in_array($width, ['280', '320', '400', '480'], true)) {
            $css .= $o . '{--w:min(' . $width . 'px,88vw)}';
        }

        // Side: physical, so "Left" is the left of the screen on a right-to-left site too.
        $css .= $o . '{inset-inline:auto;' . ($left ? 'left' : 'right') . ':0;border-inline:0;border-' . ($left ? 'right' : 'left') . ':1px solid var(--bs-border-color)}';

        if ($effect === 'reveal') {
            // The panel does not move: it is uncovered from the edge of the screen, at the pace of the page.
            $css .= $o . '{transform:none;clip-path:inset(0 ' . ($left ? '100% 0 0' : '0 0 100%') . ');transition:clip-path ' . $ease . '}'
                . $o . '.is-open{clip-path:inset(0)}';
        } else {
            $css .= $o . '{transform:translateX(' . ($left ? '-100%' : '100%') . ');transition:transform ' . $ease . '}'
                . $o . '.is-open{transform:none}';
        }

        if ($effect === 'push' || $effect === 'reveal') {
            $css .= '.bee-page{transition:transform ' . $ease . '}'
                . 'html.is-offcanvas-open{overflow-x:clip}'
                . 'html.is-offcanvas-open .bee-page{transform:translateX(' . ($left ? 'var(--bee-offcanvas-w,0px)' : 'calc(-1 * var(--bee-offcanvas-w,0px))') . ')}'
                . '@media (prefers-reduced-motion:reduce){.bee-page{transition:none}}';
        }

        // Sub menus.
        $s = $o . '-sub-' . ((string) $p->get('offcanvas_submenu', 'accordion')) . ' .bee-nav-stack';

        switch ((string) $p->get('offcanvas_submenu', 'accordion')) {
            case 'open':
                $css .= $s . ' .bee-nav-drop{display:block}'
                    . $s . ' .bee-nav-toggle{display:none}'
                    . $s . ' .bee-nav-item{grid-template-columns:1fr}';
                break;

            case 'drilldown':
                // Panels are laid over the whole menu: the items are not their containing block.
                $css .= $s . '{position:relative;overflow:hidden;transition:min-height ' . $ease . '}'
                    . $s . ' .bee-nav-item{position:static}'
                    . $s . ' .bee-nav-drop{display:block;position:absolute;inset:0;z-index:1;padding:0;background:var(--bee-body-bg);overflow:hidden auto;visibility:hidden;transform:translateX(100%);transition:transform ' . $ease . ',visibility 0s .3s}'
                    . '[dir="rtl"] ' . $s . ' .bee-nav-drop{transform:translateX(-100%)}'
                    . $s . ' .is-open>.bee-nav-drop{visibility:visible;transform:none;transition:transform ' . $ease . '}'
                    // What the open panel covers leaves the keyboard order once the panel is in place.
                    . $s . ' .is-open>.bee-nav-link,' . $s . ' .is-open>.bee-nav-toggle,' . $s . ' .is-open~.bee-nav-item,' . $s . ' .bee-nav-item:has(~.is-open){visibility:hidden;transition:visibility 0s .3s}'
                    . $s . ' .bee-nav-toggle svg{transform:rotate(-90deg)}'
                    . '[dir="rtl"] ' . $s . ' .bee-nav-toggle svg{transform:rotate(90deg)}'
                    . $s . ' .bee-nav-back{display:flex;align-items:center;gap:.5rem;width:100%;padding:.75rem 0;border:0;border-bottom:1px solid var(--bs-border-color);background:none;color:inherit;font:inherit;font-weight:700;text-align:start;cursor:pointer}'
                    . $s . ' .bee-nav-back svg{flex:none;transform:rotate(90deg)}'
                    . '[dir="rtl"] ' . $s . ' .bee-nav-back svg{transform:rotate(-90deg)}'
                    . '@media (prefers-reduced-motion:reduce){' . $s . ',' . $s . ' .bee-nav-drop{transition:none!important}}';
                break;
        }

        return "/* Offcanvas */\n" . $css;
    }

    /**
     * Heading sizes of a type scale (Typography tab): H6 = 1rem, each level up multiplies by the ratio. H1 to H4
     * shrink on small screens (a smaller ratio at 360px, fluid up to the full size at 1200px), so a large ratio
     * never gives a phone a 4rem title.
     *
     * @return  array<string, string>  h1 => clamp(...), ... h6 => 1rem; [] for no scale
     */
    public static function typeScale(string $ratio): array
    {
        $r = (float) $ratio;

        if (!\in_array($ratio, ['1.125', '1.2', '1.25', '1.333', '1.414', '1.5'], true) || $r <= 1) {
            return [];
        }

        $small = 1 + ($r - 1) * .6;
        $round = static fn (float $v) => rtrim(rtrim(number_format($v, 3, '.', ''), '0'), '.');
        $out   = [];

        foreach (['h6' => 0, 'h5' => 1, 'h4' => 2, 'h3' => 3, 'h2' => 4, 'h1' => 5] as $h => $step) {
            $max = $r ** $step;
            $min = $small ** $step;

            if ($step < 2 || $max - $min < .05) {
                $out[$h] = $round($max) . 'rem';
                continue;
            }

            // Linear from 360px (min) to 1200px (max): slope in vw, intercept in rem (16px).
            $slope     = ($max - $min) * 16 / 840;
            $intercept = $min - $slope * 360 / 16;
            $out[$h]   = 'clamp(' . $round($min) . 'rem, ' . $round($intercept) . 'rem + ' . $round($slope * 100) . 'vw, ' . $round($max) . 'rem)';
        }

        return $out;
    }

    /**
     * Roles (body background, link color...) point to a palette token, so they follow the scheme.
     */
    private function roles(): array
    {
        // Header and footer roles: template defaults only, the sections take their colors from the Layouts tab.
        $own    = array_filter((array) ($this->colors()['roles'] ?? []), static fn ($role) => !preg_match('/^(header|footer)-/', (string) $role), ARRAY_FILTER_USE_KEY);
        $roles  = array_merge((array) ($this->manifest['colors']['roles'] ?? []), $own);
        $tokens = $this->tokenNames();
        $vars   = [];

        foreach ($roles as $role => $token) {
            $role  = Sanitize::ident($role);
            $token = (string) $token;

            if ($role && \in_array($token, $tokens, true)) {
                $vars['--bee-' . $role]          = 'var(--bee-' . $token . ')';
                $vars['--bee-' . $role . '-rgb'] = 'var(--bee-' . $token . '-rgb)';
            }
        }

        return $vars;
    }

    /**
     * Closest weight the Google font really has (an unknown weight makes Google reject the whole request).
     * Read from the admin font list: only at compile time, i.e. on style save.
     */
    private static function nearestWeight(string $family, string $weight): string
    {
        static $list = null;

        if ($list === null) {
            $file = JPATH_ROOT . '/' . \Joomla\Plugin\System\Bee\Bee::MEDIA . '/data/fonts.json';
            $list = [];

            foreach ((array) json_decode(is_file($file) ? (string) file_get_contents($file) : '[]', true) as $font) {
                $list[$font[0] ?? ''] = array_map('intval', (array) ($font[2] ?? []));
            }
        }

        $available = $list[$family] ?? [];

        if (!$available || \in_array((int) $weight, $available, true)) {
            return $weight;
        }

        usort($available, static fn ($a, $b) => abs($a - (int) $weight) <=> abs($b - (int) $weight) ?: $b <=> $a);

        return (string) $available[0];
    }

    private function typography(): array
    {
        $p    = $this->params;
        $vars = [];

        // Weight each group really uses (the SCSS defaults when not set): headings 700, menu 500.
        $used = [
            'body'    => Sanitize::weight($p->get('fw_base')),
            'heading' => Sanitize::weight($p->get('fw_heading')) ?: '700',
            'nav'     => Sanitize::weight($p->get('fw_nav')) ?: '500',
        ];
        $bodyFamily = Sanitize::family((new Registry($p->get('font_body', '')))->get('family', ''));

        foreach (['body' => $p->get('fw_base'), 'heading' => $p->get('fw_heading'), 'nav' => $p->get('fw_nav')] as $group => $weight) {
            $font = new Registry($p->get('font_' . $group, ''));
            $family = Sanitize::family($font->get('family', ''));

            if ($family === '') {
                // Headings / menu without a font of their own use the Page font (CSS inherit):
                // load their weight with it, or the browser fakes bold.
                if ($group !== 'body' && $bodyFamily !== '') {
                    $this->fonts[$bodyFamily] = array_merge($this->fonts[$bodyFamily] ?? [], [self::nearestWeight($bodyFamily, $used[$group])]);
                }

                continue;
            }

            $weights = array_filter(array_map([Sanitize::class, 'weight'], (array) $font->get('weights', [])));

            if (Sanitize::weight($weight)) {
                $weights[] = Sanitize::weight($weight);
            }

            $this->fonts[$family] = array_merge($this->fonts[$family] ?? [], $weights ?: ['400']);

            $category = (string) $font->get('category', '');
            $stack    = self::FALLBACK[$category] ?? self::FALLBACK['default'];
            $vars['--bee-font-' . $group] = '"' . $family . '", ' . $stack;
        }

        $this->put($vars, '--bee-fs-base', Sanitize::size($p->get('fs_base')));
        $this->put($vars, '--bee-lh-base', Sanitize::number($p->get('lh_base')));
        $this->put($vars, '--bee-fw-base', Sanitize::weight($p->get('fw_base')));
        $this->put($vars, '--bee-ls-base', Sanitize::size($p->get('ls_base')));
        $this->put($vars, '--bee-fw-heading', Sanitize::weight($p->get('fw_heading')));
        $this->put($vars, '--bee-lh-heading', Sanitize::number($p->get('lh_heading')));
        $this->put($vars, '--bee-ls-heading', Sanitize::size($p->get('ls_heading')));

        // Heading sizes: the type scale (each level the one below times the ratio), then a size set for one level.
        $scale = self::typeScale((string) $p->get('type_scale', ''));

        foreach (self::HEADINGS as $h) {
            $this->put($vars, '--bee-fs-' . $h, Sanitize::size($p->get('fs_' . $h)) ?: ($scale[$h] ?? ''));
        }

        $this->put($vars, '--bee-fs-nav', Sanitize::size($p->get('fs_nav')));
        $this->put($vars, '--bee-fw-nav', Sanitize::weight($p->get('fw_nav')));
        $this->put($vars, '--bee-lh-nav', Sanitize::number($p->get('lh_nav')));
        $this->put($vars, '--bee-ls-nav', Sanitize::size($p->get('ls_nav')));

        return $vars;
    }

    private function elements(): array
    {
        $vars = [];
        $m    = $this->manifest;

        // Corner radius scale (Scale, bee.json "scales"): every step, then the global one and the elements.
        foreach (Scale::radius($m) as $name => $px) {
            $vars['--bee-radius-' . $name] = $px === 0 ? '0' : $px . 'px';
        }

        $global = Scale::radiusStep($m, $this->params->get('radius', '')) ?: Scale::default($m, 'radius');
        $var    = static fn (string $step) => 'var(--bee-radius-' . $step . ')';

        $vars['--bee-radius'] = $var($global);

        // Bootstrap's radius set: the steps around the global one (even sizes, no "* 1.5").
        $vars['--bs-border-radius']      = 'var(--bee-radius)';
        $vars['--bs-border-radius-sm']   = $var(Scale::step($m, $global, -1));
        $vars['--bs-border-radius-lg']   = $var(Scale::step($m, $global, 1));
        $vars['--bs-border-radius-xl']   = $var(Scale::step($m, $global, 2));
        $vars['--bs-border-radius-xxl']  = $var(Scale::step($m, $global, 3));
        $vars['--bs-border-radius-pill'] = isset(Scale::radius($m)['pill']) ? $var('pill') : '9999px';

        // Elements: '' = follow the global radius (cards: one step rounder, as in most designs).
        $btn = Scale::radiusStep($m, $this->params->get('radius_btn', ''))
            ?: (['square' => 'none', 'pill' => 'pill'][(string) $this->params->get('btn_shape', '')] ?? '');
        $input = Scale::radiusStep($m, $this->params->get('radius_input', ''));
        $card  = Scale::radiusStep($m, $this->params->get('radius_card', ''));

        $vars['--bee-radius-btn']   = $btn !== '' ? $var($btn) : 'var(--bee-radius)';
        $vars['--bee-radius-input'] = $input !== '' && $input !== 'pill' ? $var($input) : 'var(--bee-radius)';
        $vars['--bee-radius-card']  = $card !== '' && $card !== 'pill' ? $var($card) : 'var(--bs-border-radius-lg)';
        $vars['--bee-btn-radius']   = 'var(--bee-radius-btn)';   // name used by the template SCSS before 2.1

        // Control size (inputs, selects, buttons): height, font size, side padding; the top / bottom padding is
        // worked out from the height, so a field and a button side by side always have the same height.
        // --bee-ctl-md-* is the size chosen here, the other size classes are steps of the ladder around it.
        foreach (Scale::relative($m, $this->controlSize()) as $name => $size) {
            foreach ($size as $key => $px) {
                $vars['--bee-ctl-' . $name . '-' . $key] = Scale::rem($px);
            }
        }

        $vars = array_merge($vars, self::controlVars('md', $btn === 'pill'));

        // Section spacing (the .pt-* / .pb-* / .py-* classes, section settings of the Layout tab).
        foreach (Scale::space($m) as $name => $px) {
            $vars['--bee-space-' . $name] = $px === 0 ? '0' : 'calc(' . Scale::rem($px) . ' * var(--bee-space-scale, 1))';
        }

        $this->put($vars, '--bee-logo-height', Sanitize::size($this->params->get('logo_height')));

        // Container (Layout tab): read by .container / .container-fluid of the template ('' = the SCSS fallback).
        $this->put($vars, '--bee-container', $this->presetSize('container_width'));
        $this->put($vars, '--bee-gutter', $this->presetSize('gutter'));

        // Main menu dropdown width (Navigation tab): read by .bee-nav-drop ('' = the SCSS fallback, 16rem).
        // Mega menus are not affected: their width comes from their own settings.
        $this->put($vars, '--bee-menu-drop-width', $this->presetSize('nav_drop_width'));

        return $vars;
    }

    /**
     * Variables of the control size in use (the template SCSS mixin bee-ctl() does the same for a size class):
     * --bee-ctl-h / -fs / -px / -px-input, and -py worked out from them (line height 1.5, 1px borders).
     * Pill buttons get at least half their height as side padding, so the label stays off the curve.
     */
    public static function controlVars(string $size, bool $pill = false, string $height = ''): array
    {
        $h = $height ?: 'var(--bee-ctl-' . $size . '-h)';

        return [
            '--bee-ctl-h'        => $h,
            '--bee-ctl-fs'       => 'var(--bee-ctl-' . $size . '-fs)',
            '--bee-ctl-lh'       => '1.5',
            '--bee-ctl-py'       => 'calc((' . $h . ' - var(--bee-ctl-' . $size . '-fs) * 1.5 - 2px) / 2)',
            '--bee-ctl-px'       => $pill ? 'max(var(--bee-ctl-' . $size . '-px), calc(' . $h . ' / 2))' : 'var(--bee-ctl-' . $size . '-px)',
            '--bee-ctl-px-input' => 'var(--bee-ctl-' . $size . '-px-input)',
        ];
    }

    /**
     * The base control height of the style (Elements tab: "40"), or the template default.
     */
    private function controlSize(): string
    {
        return Scale::controlStep($this->manifest, $this->params->get('control_size', ''))
            ?: Scale::default($this->manifest, 'control');
    }

    /**
     * Phones / tablets (pointer: coarse): the base size and the larger ones at least as tall as a touch
     * target (--bee-ctl-h and -py follow --bee-ctl-md-h). Smaller classes (.btn-sm, .btn-xs) stay small.
     */
    private function touch(): string
    {
        $vars = [];

        foreach (Scale::relative($this->manifest, $this->controlSize()) as $name => $size) {
            if (Scale::RELATIVE[$name] >= 0 && $size['h'] < Scale::TOUCH) {
                $vars['--bee-ctl-' . $name . '-h'] = Scale::rem(Scale::TOUCH);
            }
        }

        return $vars ? '@media (pointer:coarse){:root{' . $this->declarations($vars) . '}}' : '';
    }

    private function colors(): array
    {
        static $cache = [];
        $raw = (string) $this->params->get('colors', '');

        if (!isset($cache[$raw])) {
            $data        = json_decode($raw, true);
            $cache[$raw] = \is_array($data) ? $data : [];
        }

        return $cache[$raw];
    }

    /**
     * Every usable palette name: template tokens, then user colors and their "on-" pair.
     */
    private function tokenNames(): array
    {
        $names = $this->baseTokenNames();

        foreach ($this->customNames() as $name) {
            $names[] = $name;
            $names[] = 'on-' . $name;
        }

        return $names;
    }

    private function baseTokenNames(): array
    {
        return array_values(array_filter((array) ($this->manifest['colors']['tokens'] ?? []), [Sanitize::class, 'ident']));
    }

    /**
     * Custom color slots of the template (bee.json "colors.custom", default custom-1 ... custom-4).
     * Their values are set per palette in the Colors tab; only their display names are free.
     */
    private function customNames(): array
    {
        $base  = $this->baseTokenNames();
        $slots = (array) ($this->manifest['colors']['custom'] ?? self::CUSTOM_SLOTS);
        $out   = [];

        foreach ($slots as $name) {
            $name = strtolower((string) $name);

            if (
                !preg_match('/^[a-z][a-z0-9-]{0,30}$/', $name) || str_starts_with($name, 'on-')
                || \in_array($name, $base, true) || \in_array($name, $out, true)
            ) {
                continue;
            }

            $out[] = $name;

            if (\count($out) >= self::MAX_CUSTOM) {
                break;
            }
        }

        return $out;
    }

    /**
     * A size picked from a dropdown of presets ("1280" = 1280px) or "custom" = the size typed in <name>_custom.
     * '' = template default.
     */
    private function presetSize(string $name): string
    {
        $value = (string) $this->params->get($name, '');

        return Sanitize::size($value === 'custom' ? $this->params->get($name . '_custom', '') : $value);
    }

    private function put(array &$vars, string $name, string $value): void
    {
        if ($value !== '') {
            $vars[$name] = $value;
        }
    }

    private function declarations(array $vars): string
    {
        $out = '';

        foreach ($vars as $name => $value) {
            if ($value !== '') {
                $out .= $name . ':' . $value . ';';
            }
        }

        return $out;
    }
}
