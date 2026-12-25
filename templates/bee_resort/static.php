<?php

/**
 * @package     Bee Resort
 * @license     GNU General Public License version 2 or later
 *
 * Assets of the pages the framework does not render: error.php and component.php (print, modals, iframes).
 * Template CSS, the compiled CSS of the active style (colors, fonts, sizes) and its Google Fonts, the Custom CSS,
 * light / dark. Plain PHP on purpose, no framework call: the error page must never fail twice.
 *
 *     $page = (require __DIR__ . '/static.php')($this);
 *     <html <?php echo $page['attrs']; ?>> ... <head> ... <?php echo $page['head']; ?>
 */

use Joomla\CMS\Document\HtmlDocument;
use Joomla\CMS\Factory;

\defined('_JEXEC') or die;

return static function (HtmlDocument $doc): array {
    $app    = Factory::getApplication();
    $tpl    = $app->getTemplate(true);
    $name   = basename((string) ($tpl->template ?? ''));
    $parent = basename((string) ($tpl->parent ?? '')) ?: $name;
    $params = $tpl->params ?? null;
    $wa     = $doc->getWebAssetManager();
    $e      = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

    // Template CSS: the child template's own asset when it has one, else the parent's.
    $root = '';

    foreach (array_unique([$name, $parent]) as $candidate) {
        if ($candidate !== '' && $wa->assetExists('style', 'template.' . $candidate)) {
            $root = 'template.' . $candidate;
            $wa->useStyle($root);
            break;
        }
    }

    // Compiled data of the style (Bee Compiler): CSS file, Google Fonts URL. Missing until the style is saved
    // or a page is rendered once: the template CSS alone is still a working page.
    $file = JPATH_ROOT . '/templates/' . $name . '/css/generated/style-' . (int) ($tpl->id ?? 0) . '.php';
    $data = $name !== '' && is_file($file) ? include $file : null;
    $last = $root !== '' ? [$root] : [];

    if (\is_array($data) && !empty($data['css']) && is_file(JPATH_ROOT . '/' . $data['css'])) {
        $wa->registerAndUseStyle('bee.style', $data['css'], ['version' => (string) ($data['hash'] ?? 'auto')], [], $last);
        $last = ['bee.style'];
    }

    if (\is_array($data) && !empty($data['fonts'])) {
        $remote = str_starts_with((string) $data['fonts'], 'https://');

        if ($remote) {
            $doc->addHeadLink('https://fonts.googleapis.com', 'preconnect');
            $doc->addHeadLink('https://fonts.gstatic.com', 'preconnect', 'rel', ['crossorigin' => '']);
        }

        $wa->registerAndUseStyle('bee.fonts', (string) $data['fonts'], ['version' => $remote ? false : (string) ($data['hash'] ?? 'auto')]);
    }

    // Custom CSS (Advanced Settings > Customize style).
    $custom = 'templates/' . $name . '/custom/css/custom.css';

    if ($name !== '' && is_file(JPATH_ROOT . '/' . $custom)) {
        $wa->registerAndUseStyle('bee.custom', $custom, ['version' => (string) filemtime(JPATH_ROOT . '/' . $custom)], [], $last);
    }

    // Light / dark, as on the other pages (Renderer): the visitor's choice before the first paint.
    $toggle  = !\is_object($params) || $params->get('scheme_toggle', 1);
    $default = $toggle && \is_object($params) ? (string) $params->get('scheme_default', 'light') : 'light';
    $default = \in_array($default, ['light', 'dark', 'auto'], true) ? $default : 'light';
    $scheme  = $default === 'dark' ? 'dark' : 'light';
    $attrs   = 'lang="' . $e($doc->language) . '" dir="' . $e($doc->direction) . '" data-bee-scheme="' . $scheme . '" data-bs-theme="' . $scheme . '"';
    $head    = '';

    if ($toggle) {
        $attrs .= ' data-bee-default="' . $default . '"';
        $head   = "<script>(function(d){var s;try{s=localStorage.getItem('bee-scheme')}catch(e){}"
            . "if(s!=='light'&&s!=='dark'){s=d.dataset.beeDefault==='auto'?(matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light'):d.dataset.beeScheme}"
            . "d.dataset.beeScheme=s;d.dataset.bsTheme=s})(document.documentElement);</script>";
    }

    return ['attrs' => $attrs, 'head' => $head];
};
