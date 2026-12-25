<?php

/**
 * @package     Bee Framework
 * @license     GNU General Public License version 2 or later
 */

namespace Joomla\Plugin\System\Bee\Feature;

use Joomla\Plugin\System\Bee\Template\Theme;

\defined('_JEXEC') or die;

/**
 * Section settings (Layout tab, gear of a section) as classes:
 *
 *     {"bg": "primary", "color": "", "link": "", "link_hover": "", "pt": "sm", "pb": "xs", "class": "my-hero",
 *      "width": "fluid", "height": "75", "hide": "mobile", "image": "images/hero.jpg",
 *      "bg_size": "contain", "bg_position": "top", "bg_repeat": "", "bg_attachment": "fixed"}
 *     => bg-primary text-on-primary link-color-on-primary link-hover-on-primary pt-sm pb-xs section-fluid
 *        min-vh-75 section-center hide-mobile has-bg-image bg-size-contain bg-pos-top bg-fixed my-hero
 *        + style="--bee-section-image:url(/images/hero.jpg)" (the one setting a class cannot carry)
 *
 * The same utility classes anyone can write in a layout or in custom HTML (Css\Generator::utilities()).
 * A background without a text color takes its "on-" pair when there is one, and the links the text color.
 *
 * The sections are markup of the layout files, so the classes are added to the page once it is rendered
 * (onAfterRender): to the first element whose id is bee-<id> or <id>, or that has the class bee-section-<id>.
 */
final class Sections
{
    private const TAGS = 'section|div|main|header|footer|aside|nav|article';

    /**
     * @var  array<string, string>  section id => classes, for the page being rendered
     */
    private static array $classes = [];

    /**
     * @var  array<string, string>  section id => style attribute (background image), for the page being rendered
     */
    private static array $styles = [];

    /**
     * Section settings that are a choice of classes: value => classes (Css\Generator::utilities()).
     */
    private const CHOICES = [
        'width'  => ['fluid' => 'section-fluid', 'flush' => 'section-flush'],
        'height' => ['50' => 'min-vh-50 section-center', '75' => 'min-vh-75 section-center', '100' => 'min-vh-100 section-center'],
        'hide'   => ['mobile' => 'hide-mobile', 'desktop' => 'hide-desktop'],
    ];

    /**
     * Background image settings (only with an image): value => class; '' is the default of .has-bg-image
     * (cover, center, no-repeat, scroll).
     */
    public const IMAGE_CHOICES = [
        'bg_size'       => ['contain' => 'bg-size-contain', 'auto' => 'bg-size-auto'],
        'bg_position'   => [
            'top' => 'bg-pos-top', 'bottom' => 'bg-pos-bottom', 'left' => 'bg-pos-left', 'right' => 'bg-pos-right',
            'top-left' => 'bg-pos-top-left', 'top-right' => 'bg-pos-top-right',
            'bottom-left' => 'bg-pos-bottom-left', 'bottom-right' => 'bg-pos-bottom-right',
        ],
        'bg_repeat'     => ['repeat' => 'bg-repeat', 'repeat-x' => 'bg-repeat-x', 'repeat-y' => 'bg-repeat-y'],
        'bg_attachment' => ['fixed' => 'bg-fixed'],
    ];

    /**
     * Reads the classes of the style (Renderer). Nothing to do later when no section has one.
     */
    public static function enable(Theme $theme): void
    {
        $json          = (string) $theme->params->get('sections', '');
        self::$classes = self::classes($json, self::tokens($theme->manifest()));
        self::$styles  = self::styles($json);
    }

    public static function active(): bool
    {
        return self::$classes !== [] || self::$styles !== [];
    }

    /**
     * section id => style attribute: the background image as a CSS variable.
     *
     * @return  array<string, string>
     */
    public static function styles(string $json): array
    {
        $settings = json_decode($json, true);
        $out      = [];

        foreach (\is_array($settings) ? $settings : [] as $id => $section) {
            if (\is_array($section) && preg_match('/^[a-z][a-z0-9_-]*$/i', (string) $id) && ($url = self::image((string) ($section['image'] ?? ''))) !== '') {
                // Unquoted: image() leaves no quote, parenthesis, space or backslash. A quote would be written
                // &quot; in the attribute, which Joomla's SEF plugin takes for a relative URL and prefixes again.
                $out[(string) $id] = '--bee-section-image:url(' . $url . ')';
            }
        }

        return $out;
    }

    /**
     * URL of a background image: a path of the site (images/hero.jpg) or an http(s) URL. '' when unsafe: no
     * quote, parenthesis or backslash, so it cannot leave url("..."); spaces become %20.
     */
    public static function image(string $value): string
    {
        $value = str_replace(' ', '%20', trim(preg_replace('/#.*$/', '', $value)));

        if ($value === '' || !preg_match('#^(https?://[a-z0-9.-]+(:\d+)?)?/?[a-z0-9_./%~+@-]+$#i', $value) || str_contains($value, '..')) {
            return '';
        }

        return preg_match('#^https?://#i', $value) ? $value : \Joomla\CMS\Uri\Uri::root(true) . '/' . ltrim($value, '/');
    }

    /**
     * Palette names of the template: its tokens, the custom color slots and their "on-" pair.
     *
     * @return  string[]
     */
    public static function tokens(array $manifest): array
    {
        $tokens = (array) ($manifest['colors']['tokens'] ?? []);

        foreach ((array) ($manifest['colors']['custom'] ?? ['custom-1', 'custom-2', 'custom-3', 'custom-4']) as $name) {
            $tokens[] = (string) $name;
            $tokens[] = 'on-' . $name;
        }

        return array_values(array_filter(array_map('strval', $tokens), static fn ($t) => preg_match('/^[a-z][a-z0-9-]*$/', $t)));
    }

    /**
     * The classes of one section's settings, in a fixed order (colors, spacing, extra class).
     */
    public static function rowClasses(array $section, array $tokens): string
    {
        $pick  = static fn ($key) => \in_array((string) ($section[$key] ?? ''), $tokens, true) ? (string) $section[$key] : '';
        $space = static fn ($key) => preg_match('/^[a-z0-9][a-z0-9-]*$/', (string) ($section[$key] ?? '')) ? (string) $section[$key] : '';
        $bg    = $pick('bg');
        $text  = $pick('color');
        $link  = $pick('link');
        $hover = $pick('link_hover');

        if ($bg !== '' && $text === '' && \in_array('on-' . $bg, $tokens, true)) {
            $text = 'on-' . $bg;
        }

        if ($bg !== '' && $link === '') {
            $link = $text;
        }

        if ($link !== '' && $hover === '') {
            $hover = $link;
        }

        $choice = static fn ($key) => self::CHOICES[$key][(string) ($section[$key] ?? '')] ?? '';
        $image  = self::image((string) ($section['image'] ?? '')) !== '';
        $look   = static fn ($key) => $image ? (self::IMAGE_CHOICES[$key][(string) ($section[$key] ?? '')] ?? '') : '';

        $out = [
            $bg !== '' ? 'bg-' . $bg : '',
            $text !== '' ? 'text-' . $text : '',
            $link !== '' ? 'link-color-' . $link : '',
            $hover !== '' ? 'link-hover-' . $hover : '',
            $space('pt') !== '' ? 'pt-' . $space('pt') : '',
            $space('pb') !== '' ? 'pb-' . $space('pb') : '',
            $choice('width'),
            $choice('height'),
            $choice('hide'),
            $image ? 'has-bg-image' : '',
            $look('bg_size'),
            $look('bg_position'),
            $look('bg_repeat'),
            $look('bg_attachment'),
            self::clean((string) ($section['class'] ?? '')),
        ];

        return self::clean(implode(' ', $out));
    }

    /**
     * section id => classes, only the ids and classes that are safe to write.
     *
     * @return  array<string, string>
     */
    public static function classes(string $json, array $tokens = []): array
    {
        $settings = json_decode($json, true);
        $out      = [];

        foreach (\is_array($settings) ? $settings : [] as $id => $section) {
            if (!\is_array($section) || !preg_match('/^[a-z][a-z0-9_-]*$/i', (string) $id)) {
                continue;
            }

            $classes = self::rowClasses($section, $tokens);

            if ($classes !== '') {
                $out[(string) $id] = $classes;
            }
        }

        return $out;
    }

    /**
     * Class names only: letters, digits, - _ : / . (Tailwind-like names too), one space apart.
     */
    public static function clean(string $value): string
    {
        $names = preg_split('/\s+/', trim($value)) ?: [];
        $names = array_filter($names, static fn ($name) => preg_match('/^-?[a-z_][a-z0-9_:\/.-]*$/i', $name));

        return implode(' ', array_unique($names));
    }

    /**
     * Adds the classes / style of each configured section to its element. Each section is looked up with
     * strpos (id="bee-<id>", id="<id>", class bee-section-<id>) and only that tag is parsed: the cost follows the
     * number of configured sections, not the size of the page.
     */
    public static function process(string $html): string
    {
        $start = stripos($html, '<body');

        if ((!self::$classes && !self::$styles) || $start === false) {
            return $html;
        }

        $body = substr($html, $start);

        foreach (array_keys(self::$classes + self::$styles) as $key) {
            $tag = self::find($body, (string) $key);

            if ($tag === null) {
                continue;
            }

            [$offset, $length, $name, $attrs] = $tag;
            $attrs = self::apply($attrs, self::$classes[$key] ?? '', self::$styles[$key] ?? '');
            $body  = substr_replace($body, '<' . $name . $attrs . '>', $offset, $length);
        }

        return substr($html, 0, $start) . $body;
    }

    /**
     * First element of the section: [offset, length, tag name, attributes] of its opening tag, or null.
     */
    private static function find(string $body, string $key): ?array
    {
        $best = null;

        foreach (['id="bee-' . $key . '"', 'id="' . $key . '"', 'bee-section-' . $key] as $needle) {
            for ($pos = strpos($body, $needle); $pos !== false; $pos = strpos($body, $needle, $pos + 1)) {
                if ($best !== null && $pos >= $best[0]) {
                    break;
                }

                $open = strrpos(substr($body, 0, $pos), '<');

                if ($open === false
                    || !preg_match('/\G<(' . self::TAGS . ')\b((?:[^>"\']|"[^"]*"|\'[^\']*\')*)>/Ai', $body, $m, 0, $open)
                    || $open + \strlen($m[0]) <= $pos) {
                    continue;
                }

                $id    = preg_match('/\bid\s*=\s*"([^"]*)"/i', $m[2], $i) ? $i[1] : '';
                $class = preg_match('/\bclass\s*=\s*"([^"]*)"/i', $m[2], $c) ? $c[1] : '';

                if ($id === 'bee-' . $key || $id === $key || preg_match('/(?:^|\s)bee-section-' . preg_quote($key, '/') . '(?:\s|$)/', $class)) {
                    $best = [$open, \strlen($m[0]), $m[1], $m[2]];
                    break;
                }
            }
        }

        return $best;
    }

    /**
     * Attributes of a tag with the section classes added to its class and the style put before its own.
     */
    private static function apply(string $attrs, string $classes, string $style): string
    {
        $quote = static fn (string $v) => str_replace(['\\', '$'], ['\\\\', '\\$'], $v);

        if ($classes !== '') {
            $value = htmlspecialchars($classes, ENT_QUOTES, 'UTF-8');
            $attrs = preg_match('/\bclass\s*=\s*"/i', $attrs)
                ? preg_replace('/\bclass\s*=\s*"([^"]*)"/i', 'class="$1 ' . $quote($value) . '"', $attrs, 1)
                : $attrs . ' class="' . $value . '"';
        }

        if ($style !== '') {
            $value = htmlspecialchars($style, ENT_QUOTES, 'UTF-8');
            $attrs = preg_match('/\bstyle\s*=\s*"/i', $attrs)
                ? preg_replace('/\bstyle\s*=\s*"([^"]*)"/i', 'style="' . $quote($value) . ';$1"', $attrs, 1)
                : $attrs . ' style="' . $value . '"';
        }

        return $attrs;
    }
}
