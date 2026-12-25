<?php

/**
 * @package     Bee Framework
 * @license     GNU General Public License version 2 or later
 */

namespace Joomla\Plugin\System\Bee\Template;

use Joomla\Plugin\System\Bee\Feature\GlobalSettings;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/**
 * A site template style using the Bee framework: name, parent (child templates),
 * style id, params and the bee.json manifest.
 */
final class Theme
{
    private static array $xmlCache = [];

    private ?array $manifest = null;

    public function __construct(
        public readonly string $name,
        public readonly string $parent,
        public readonly int $styleId,
        public readonly Registry $params
    ) {
    }

    /**
     * Active site template (frontend).
     */
    public static function fromTemplate(object $template): self
    {
        $params = $template->params instanceof Registry ? $template->params : new Registry($template->params ?? '');

        // Shared settings of the template (Performance, Custom code: custom/settings.json) win over the style.
        GlobalSettings::apply((string) $template->template, $params);

        return new self((string) $template->template, (string) ($template->parent ?? ''), (int) ($template->id ?? 0), $params);
    }

    /**
     * A template style being saved (admin).
     */
    public static function fromStyle(string $template, int $styleId, Registry $params): self
    {
        $xml    = self::xml($template);
        $params = clone $params;

        // Shared settings of the template (Performance, Custom code: custom/settings.json) win over the style.
        GlobalSettings::apply($template, $params);

        return new self($template, $xml ? trim((string) $xml->parent) : '', $styleId, $params);
    }

    public static function isBee(string $template): bool
    {
        $xml = self::xml($template);

        return $xml && (string) $xml->bee !== '';
    }

    private static function xml(string $template): ?\SimpleXMLElement
    {
        $template = basename($template);

        if (!\array_key_exists($template, self::$xmlCache)) {
            $file = JPATH_SITE . '/templates/' . $template . '/templateDetails.xml';
            self::$xmlCache[$template] = is_file($file) ? (simplexml_load_file($file) ?: null) : null;
        }

        return self::$xmlCache[$template];
    }

    /**
     * Name used for the template assets: the parent for a child template.
     */
    public function root(): string
    {
        return $this->parent ?: $this->name;
    }

    /**
     * Folder of the files a user creates or changes (layouts/, blocks, sublayouts), in the template folder:
     * templates/<template>/custom/<same path as the original>. It is not listed in templateDetails.xml, so a
     * template update (which only replaces / removes what the manifest lists) leaves it alone.
     */
    public const CUSTOM = 'custom';

    /**
     * Template folders, the first file found wins: child custom/, child, parent custom/, parent.
     */
    public function dirs(): array
    {
        $dirs = [];

        foreach (array_filter([$this->name, $this->parent]) as $template) {
            $root   = JPATH_SITE . '/templates/' . $template;
            $dirs[] = $root . '/' . self::CUSTOM;
            $dirs[] = $root;
        }

        return $dirs;
    }

    /**
     * Where the editor writes: custom/ of the style's template.
     */
    public function customDir(): string
    {
        return JPATH_SITE . '/templates/' . $this->name . '/' . self::CUSTOM;
    }

    /**
     * Path of an editable file from the template folder: layout "default" => layouts/default.php,
     * block "mainbody/mainbody-full" => layouts/blocks/mainbody/mainbody-full.php.
     */
    public static function path(string $kind, string $name): string
    {
        return 'layouts/' . (['layout' => '', 'block' => 'blocks/', 'sublayout' => 'sublayouts/'][$kind] ?? '') . $name . '.php';
    }

    /**
     * Files the editor can open: kind, name, title, custom (a copy in custom/ of this template),
     * original (a file of the template itself, that "Reset" goes back to).
     */
    public function editableFiles(): array
    {
        $out    = [];
        $custom = $this->customDir();
        $kinds  = ['layout' => $this->layoutFiles(), 'block' => $this->blockFiles(), 'sublayout' => $this->sublayoutFiles()];

        foreach ($kinds as $kind => $files) {
            foreach ($files as $name => $file) {
                $relative = self::path($kind, $name);
                $original = false;

                foreach ($this->dirs() as $dir) {
                    $original = $original || ($dir !== $custom && is_file($dir . '/' . $relative));
                }

                $label = ['layout' => 'Layout', 'block' => 'Block', 'sublayout' => 'Sublayout'][$kind];

                $out[] = [
                    'kind'     => $kind,
                    'name'     => (string) $name,
                    'title'    => self::title((string) file_get_contents($file), $label, basename((string) $name)),
                    'custom'   => is_file($custom . '/' . $relative),
                    'original' => $original,
                ];
            }
        }

        return $out;
    }

    public function find(string $relative): ?string
    {
        foreach ($this->dirs() as $dir) {
            if (is_file($dir . '/' . $relative)) {
                return $dir . '/' . $relative;
            }
        }

        return null;
    }

    /**
     * bee.json of the template (the child one merged over the parent one), plus the layouts:
     * one PHP file per layout, layouts/<name>.php, a whole page as in Bee 1 (a child file replaces the parent one).
     * See layoutInfo() for what is read from a layout file.
     */
    public function manifest(): array
    {
        if ($this->manifest === null) {
            $this->manifest = [];

            foreach (array_reverse($this->dirs()) as $dir) {
                $file = $dir . '/bee.json';

                if (is_file($file)) {
                    $data = json_decode((string) file_get_contents($file), true);

                    if (\is_array($data)) {
                        $this->manifest = array_replace_recursive($this->manifest, $data);
                    }
                }
            }

            $this->manifest['layouts'] = [];

            foreach ($this->layoutFiles() as $name => $file) {
                $this->manifest['layouts'][$name] = $this->layoutInfo((string) file_get_contents($file), $name);
            }

            $this->manifest['sublayouts'] = [];

            foreach ($this->sublayoutFiles() as $name => $file) {
                $this->manifest['sublayouts'][$name] = self::title((string) file_get_contents($file), 'Sublayout', $name);
            }
        }

        return $this->manifest;
    }

    /**
     * What a layout file contains, read without running it (Layouts tab wireframe, checks on save):
     *   title   "Layout: ..." in its header comment
     *   blocks  the $bee->block('name') it uses (layouts/blocks/<name>.php)
     *   frames  the sections of the page in order, blocks followed: [id, anchor, block, rows]; rows are the
     *           Bootstrap rows / columns of its markup with the module positions they hold.
     *
     * The markup is read as a tree (opening / closing tags), so a section ends where its element ends.
     * A section is a <section>, <div>, <header>, <main>, <footer>, <aside>, <nav> or <article> that has the class
     * "bee-section" (id from "bee-section-<id>" or its id attribute), or any of these elements with an id
     * attribute, outside such a section (<div id="body-top">). An element holding other sections is a wrapper,
     * not a section. A column is a "col-*" class (the widest breakpoint is drawn: col-12 col-lg-9 => col-9);
     * "order-*-first" puts it first. A block whose header says "Wireframe: other-block" is drawn as that block
     * (mainbody picks its variant at run time).
     */
    public function layoutInfo(string $source, string $name): array
    {
        $blocks = [];
        $frames = self::frames($this->events($source, $blocks));

        return [
            'title'    => self::title($source, 'Layout', $name),
            'blocks'   => array_values(array_unique($blocks)),
            'frames'   => $frames,
            'sections' => array_values(array_unique(array_filter(array_column($frames, 'id')))),
        ];
    }

    public static function title(string $source, string $label, string $name): string
    {
        return preg_match('/^[\s*]*' . $label . ':\s*(.+)$/mi', $source, $m) ? trim($m[1]) : ucfirst(str_replace('-', ' ', $name));
    }

    private const TAGS = 'section|div|main|header|footer|aside|nav|article';

    /**
     * Markup events of a file, in order: ['open', tag, attributes], ['close', tag], ['pos', name],
     * ['bopen', block], ['bclose', block]. Literal $bee->block('name') calls are followed (Wireframe: alias
     * honoured). PHP comments do not count; PHP inside a tag (class="<?php ... ?>") is ignored.
     */
    private function events(string $source, array &$blocks, int $depth = 0, array $seen = []): array
    {
        // HTML with each PHP segment replaced by a marker, the PHP segments apart (comments dropped).
        $html = '';
        $php  = [];

        foreach (token_get_all($source) as $token) {
            if (\is_array($token) && $token[0] === T_INLINE_HTML) {
                $html .= $token[1];
                continue;
            }

            if (\is_array($token) && \in_array($token[0], [T_OPEN_TAG, T_OPEN_TAG_WITH_ECHO], true)) {
                $php[] = '';
                $html .= "\x01" . array_key_last($php) . "\x01";
                continue;
            }

            if (!$php) {
                $php[] = '';
            }

            if (!\is_array($token) || !\in_array($token[0], [T_COMMENT, T_DOC_COMMENT, T_CLOSE_TAG], true)) {
                $php[array_key_last($php)] .= \is_array($token) ? $token[1] : $token;
            }
        }

        preg_match_all(
            '/<(\/?)(' . self::TAGS . ')\b((?:[^>"\']|"[^"]*"|\'[^\']*\')*)>'
            . '|\x01(\d+)\x01'
            . '|<jdoc:include\s+type="modules"\s+name="([a-z0-9_-]+)"/i',
            $html,
            $matches,
            PREG_SET_ORDER
        );

        $events = [];

        foreach ($matches as $m) {
            if (($m[2] ?? '') !== '') {
                $events[] = $m[1] === '/' ? ['close', strtolower($m[2])] : ['open', strtolower($m[2]), $m[3]];
            } elseif (($m[4] ?? '') !== '') {
                array_push($events, ...$this->calls($php[(int) $m[4]] ?? '', $blocks, $depth, $seen));
            } elseif (($m[5] ?? '') !== '' && $m[5] !== 'debug') {
                $events[] = ['pos', $m[5]];
            }
        }

        return $events;
    }

    /**
     * Events of the Bee calls of a PHP segment: positions, elements, blocks (followed).
     */
    private function calls(string $code, array &$blocks, int $depth, array $seen): array
    {
        preg_match_all(
            '/->\s*(modules|block)\(\s*([\'"])([a-z0-9][a-z0-9\/_-]*)\2\s*[,)]|->\s*(logo|menu|component)\(/i',
            $code,
            $matches,
            PREG_SET_ORDER
        );

        $events = [];

        foreach ($matches as $m) {
            if (($m[4] ?? '') !== '') {
                $events[] = ['pos', ['logo' => '@logo', 'menu' => 'mainmenu', 'component' => 'component'][strtolower($m[4])]];
                continue;
            }

            if (strtolower($m[1]) === 'modules') {
                $events[] = ['pos', $m[3]];
                continue;
            }

            $block    = strtolower($m[3]);
            $blocks[] = $block;

            if ($block === 'head' || $depth > 4 || \in_array($block, $seen, true) || !($file = $this->find('layouts/blocks/' . $block . '.php'))) {
                continue;
            }

            $inner = (string) file_get_contents($file);

            if (preg_match('/^[\s*]*Wireframe:\s*([a-z0-9][a-z0-9\/_-]*)/mi', $inner, $alias) && ($aliasFile = $this->find('layouts/blocks/' . $alias[1] . '.php'))) {
                $inner = (string) file_get_contents($aliasFile);
            }

            $nested   = [];
            $events[] = ['bopen', $block];
            array_push($events, ...$this->events($inner, $nested, $depth + 1, [...$seen, $block]));
            $events[] = ['bclose', $block];
        }

        return $events;
    }

    /**
     * Sections (frames) of the page from the markup events: rows of Bootstrap columns holding positions.
     */
    private static function frames(array $events): array
    {
        $nodes   = [];   // sections: id, anchor, block, strong, rows, row, col, order
        $open    = [];   // indexes of the open sections, innermost last
        $stack   = [];   // open elements: [tag, kind, node, previous row, previous col]
        $block   = null;
        $depth   = 0;
        $counter = 0;
        $loose   = null;   // section without element: positions placed outside any section, until the next one

        $node = static function (?string $id, ?string $anchor, bool $strong) use (&$nodes, &$open, &$block, &$loose): int {
            // The section it opens in holds other sections now: a wrapper, whose own positions are drawn apart.
            if ($open) {
                $nodes[end($open)]['split']  = true;
                $nodes[end($open)]['target'] = null;
            }

            $nodes[] = ['id' => $id, 'anchor' => $anchor, 'block' => $block, 'strong' => $strong, 'rows' => [], 'row' => null, 'col' => null, 'order' => PHP_INT_MAX, 'split' => false, 'target' => null];
            $open[]  = array_key_last($nodes);
            $loose   = null;

            return array_key_last($nodes);
        };

        // Section receiving what comes now: the innermost open one, else a section without element.
        $current = static function () use (&$nodes, &$open, &$loose, &$block): int {
            if ($open) {
                $n = end($open);

                if (!$nodes[$n]['split']) {
                    return $n;
                }

                // In a wrapper, after a section: a section without element, until the next one.
                if ($nodes[$n]['target'] === null) {
                    $nodes[] = ['id' => null, 'anchor' => null, 'block' => $block, 'strong' => false, 'rows' => [], 'row' => null, 'col' => null, 'order' => PHP_INT_MAX, 'split' => false, 'target' => null];
                    $nodes[$n]['target'] = array_key_last($nodes);
                }

                return $nodes[$n]['target'];
            }

            if ($loose === null) {
                $nodes[] = ['id' => null, 'anchor' => null, 'block' => $block, 'strong' => false, 'rows' => [], 'row' => null, 'col' => null, 'order' => PHP_INT_MAX, 'split' => false, 'target' => null];
                $loose   = array_key_last($nodes);
            }

            return $loose;
        };

        $addRow = static function (int $n, string $class) use (&$nodes, &$counter): void {
            $nodes[$n]['rows'][] = ['class' => $class, 'cols' => []];
            $nodes[$n]['row']    = array_key_last($nodes[$n]['rows']);
            $nodes[$n]['col']    = null;
            $nodes[$n]['order']  = min($nodes[$n]['order'], $counter++);
        };

        foreach ($events as $event) {
            switch ($event[0]) {
                case 'bopen':
                    // A block starts its own sections; what it places outside them is shown as the block.
                    if ($depth++ === 0) {
                        $block = $event[1];
                        $node(null, null, false);
                        $nodes[array_key_last($nodes)]['split'] = false;
                        $stack[] = ['#block', 'node', end($open), null, null];
                    }
                    break;

                case 'bclose':
                    if (--$depth === 0) {
                        while ($stack && array_pop($stack)[0] !== '#block') {
                        }
                        array_pop($open);
                        $block = null;
                    }
                    break;

                case 'open':
                    [, $tag, $attrs] = $event;
                    $class   = preg_match('/\bclass\s*=\s*"([^"]*)"/i', $attrs, $c) ? preg_replace('/\x01\d+\x01/', ' ', $c[1]) : '';
                    $id      = preg_match('/\bid\s*=\s*"([a-z][a-z0-9_-]*)"/i', $attrs, $i) ? $i[1] : '';
                    $classes = preg_split('/\s+/', trim($class)) ?: [];
                    $strong  = (bool) array_filter(array_map(static fn ($n) => $nodes[$n]['strong'], $open));

                    if (\in_array('bee-section', $classes, true) || preg_match('/(?:^|\s)bee-section-[a-z0-9]/', $class)) {
                        $name    = preg_match('/(?:^|\s)bee-section-([a-z0-9][a-z0-9_-]*)/', $class, $sec) ? $sec[1] : preg_replace('/^bee-/', '', $id);
                        $stack[] = [$tag, 'node', $node($name ?: null, $id ?: null, true), null, null];
                    } elseif ($id !== '' && !$strong) {
                        $stack[] = [$tag, 'node', $node(preg_replace('/^bee-/', '', $id), $id, false), null, null];
                    } elseif (\in_array('row', $classes, true)) {
                        $n       = $current();
                        $stack[] = [$tag, 'row', $n, $nodes[$n]['row'], $nodes[$n]['col']];
                        $addRow($n, implode(' ', array_filter($classes, static fn ($x) => preg_match('/^(row|align-items-\w+|justify-content-\w+)$/', $x))));
                    } elseif (($width = self::column($classes)) !== null) {
                        $n       = $current();
                        $stack[] = [$tag, 'col', $n, $nodes[$n]['row'], $nodes[$n]['col']];

                        if ($nodes[$n]['row'] === null) {
                            $addRow($n, 'row');
                        }

                        $r = $nodes[$n]['row'];
                        $nodes[$n]['rows'][$r]['cols'][] = ['class' => $width, 'positions' => [], 'first' => (bool) preg_grep('/^order(-(sm|md|lg|xl|xxl))?-first$/', $classes)];
                        $nodes[$n]['col'] = array_key_last($nodes[$n]['rows'][$r]['cols']);
                    } elseif ($open && array_intersect($classes, ['container', 'container-fluid'])) {
                        $n       = end($open);
                        $stack[] = [$tag, 'box', $n, $nodes[$n]['row'], $nodes[$n]['col']];
                        $nodes[$n]['row'] = $nodes[$n]['col'] = null;
                    } else {
                        $stack[] = [$tag, 'other', null, null, null];
                    }
                    break;

                case 'close':
                    // Closes the innermost open element of that tag (and what was left open inside it).
                    $at = null;

                    for ($k = \count($stack) - 1; $k >= 0 && $stack[$k][0] !== '#block'; $k--) {
                        if ($stack[$k][0] === $event[1]) {
                            $at = $k;
                            break;
                        }
                    }

                    while ($at !== null && \count($stack) > $at) {
                        [, $kind, $n, $row, $col] = array_pop($stack);

                        if ($kind === 'node') {
                            $open  = array_values(array_filter($open, static fn ($o) => $o !== $n));
                            $loose = null;

                            if ($open) {
                                $nodes[end($open)]['target'] = null;
                            }
                        } elseif ($kind !== 'other') {
                            $nodes[$n]['row'] = $row;
                            $nodes[$n]['col'] = $col;
                        }
                    }
                    break;

                case 'pos':
                    $n = $current();

                    if ($nodes[$n]['col'] === null) {
                        // A position outside any column: a full-width row of its own.
                        $addRow($n, 'row');
                        $nodes[$n]['rows'][$nodes[$n]['row']]['cols'][] = ['class' => 'col-12', 'positions' => [$event[1]], 'first' => false];
                        $nodes[$n]['row'] = null;
                    } else {
                        $nodes[$n]['rows'][$nodes[$n]['row']]['cols'][$nodes[$n]['col']]['positions'][] = $event[1];
                    }
                    break;
            }
        }

        // Page order; drop what holds no position (wrappers); "order-first" columns are drawn first.
        uasort($nodes, static fn ($a, $b) => $a['order'] <=> $b['order']);
        $out = [];

        foreach ($nodes as $f) {
            $rows = [];

            foreach ($f['rows'] as $r) {
                $cols = array_values(array_filter($r['cols'], static fn ($c) => $c['positions']));
                usort($cols, static fn ($a, $b) => $b['first'] <=> $a['first']);

                if ($cols) {
                    $rows[] = ['class' => $r['class'] ?: 'row', 'cols' => array_map(static fn ($c) => ['class' => $c['class'], 'positions' => array_values(array_unique($c['positions']))], $cols)];
                }
            }

            // A wrapper's own positions (before its first section) are not that element's section.
            if ($rows) {
                $out[] = $f['split'] ? ['id' => null, 'anchor' => null, 'block' => $f['block'], 'rows' => $rows] : ['id' => $f['id'], 'anchor' => $f['anchor'], 'block' => $f['block'], 'rows' => $rows];
            }
        }

        return $out;
    }

    /**
     * Column width drawn for a list of classes: the widest breakpoint wins, '' breakpoint = xs. null: no column.
     */
    private static function column(array $classes): ?string
    {
        $order = ['' => 0, 'sm' => 1, 'md' => 2, 'lg' => 3, 'xl' => 4, 'xxl' => 5];
        $best  = null;
        $rank  = -1;

        foreach ($classes as $class) {
            if (preg_match('/^col(?:-(sm|md|lg|xl|xxl))?(?:-(\d{1,2}|auto))?$/', $class, $m) && $order[$m[1] ?? ''] >= $rank) {
                $rank = $order[$m[1] ?? ''];
                $best = 'col' . (isset($m[2]) && $m[2] !== '' ? '-' . $m[2] : '');
            }
        }

        return $best;
    }

    /**
     * Layout files: name => path (child template first wins), "default" first then by name.
     * Sub folders (blocks/, sublayouts/) are not layouts.
     */
    public function layoutFiles(): array
    {
        return $this->files('layouts', true);
    }

    /**
     * Sublayouts: layouts/sublayouts/<name>.php, the main body of a page set per menu item.
     */
    public function sublayoutFiles(): array
    {
        return $this->files('layouts/sublayouts', false);
    }

    private function files(string $folder, bool $defaultFirst): array
    {
        $files = [];

        foreach (array_reverse($this->dirs()) as $dir) {
            foreach (glob($dir . '/' . $folder . '/*.php') ?: [] as $file) {
                $name = basename($file, '.php');

                if (preg_match('/^[a-z][a-z0-9-]{0,40}$/', $name)) {
                    $files[$name] = $file;
                }
            }
        }

        uksort($files, static fn ($a, $b) => ($defaultFirst ? ($b === 'default') <=> ($a === 'default') : 0) ?: strcmp($a, $b));

        return $files;
    }

    /**
     * Block files: name => path (child template first wins), layouts/blocks/<name>.php and one sub folder
     * level (mainbody/mainbody-full).
     */
    public function blockFiles(): array
    {
        $files = [];

        foreach (array_reverse($this->dirs()) as $dir) {
            $base = $dir . '/layouts/blocks/';

            foreach ([...(glob($base . '*.php') ?: []), ...(glob($base . '*/*.php') ?: [])] as $file) {
                $files[substr($file, \strlen($base), -4)] = $file;
            }
        }

        ksort($files);

        return $files;
    }

    public function blockNames(): array
    {
        return array_keys($this->blockFiles());
    }

    /**
     * Fingerprint of everything the compiled CSS depends on.
     */
    public function fingerprint(): string
    {
        $parts = [$this->params->toString()];

        foreach ($this->dirs() as $dir) {
            $parts[] = @filemtime($dir . '/bee.json');
        }

        // Date and size of the files (no read: this runs on every page). Edits made in the admin also drop the
        // compiled data (Compiler::invalidate()), so two saves within the same second are never missed.
        foreach ([...array_values($this->layoutFiles()), ...array_values($this->sublayoutFiles()), ...array_values($this->blockFiles())] as $file) {
            $parts[] = $file . '@' . @filemtime($file) . ':' . @filesize($file);
        }

        return md5(implode('|', $parts));
    }
}
