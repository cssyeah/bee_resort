<?php

/**
 * @package     Bee Framework
 * @license     GNU General Public License version 2 or later
 */

namespace Joomla\Plugin\System\Bee;

use Joomla\CMS\Document\HtmlDocument;
use Joomla\CMS\Factory;
use Joomla\CMS\WebAsset\WebAssetItem;
use Joomla\CMS\WebAsset\WebAssetManager;
use Joomla\Plugin\System\Bee\Template\Renderer;
use Joomla\Plugin\System\Bee\Template\Theme;

\defined('_JEXEC') or die;

/**
 * Entry point used by the index.php of a Bee template:
 *
 *     echo \Joomla\Plugin\System\Bee\Bee::render($this);
 */
final class Bee
{
    public const VERSION = '1.0.0';

    /**
     * Every file of the framework lives in the plugin folder (no media/plg_system_bee); the files the
     * browser loads are in its media/ folder: css/, js/, data/, images/ (icons/: SVG icons of the admin), cache/ (Optimize).
     */
    public const PATH = 'plugins/system/bee';

    public const MEDIA = self::PATH . '/media';

    /**
     * Registers the framework assets (plg_system_bee.*) from plugins/system/bee/joomla.asset.json.
     */
    public static function assets(WebAssetManager $wa): WebAssetManager
    {
        static $done = [];

        $registry = $wa->getRegistry();
        $registry->addRegistryFile(self::PATH . '/joomla.asset.json');

        // Version = date of the file: a changed file reaches browsers at once, no number to bump by hand.
        if (!isset($done[spl_object_id($registry)])) {
            $done[spl_object_id($registry)] = true;

            foreach (['script' => ['plg_system_bee.runtime', 'plg_system_bee.admin'], 'style' => ['plg_system_bee.admin']] as $type => $names) {
                foreach ($names as $name) {
                    if (!$registry->exists($type, $name)) {
                        continue;
                    }

                    $asset = $registry->get($type, $name);
                    $uri   = $asset->getUri(false);
                    $time  = @filemtime(JPATH_ROOT . '/' . $uri);

                    if ($time) {
                        $registry->add($type, new WebAssetItem($name, $uri, ['version' => (string) $time] + $asset->getOptions(), $asset->getAttributes(), $asset->getDependencies()));
                    }
                }
            }
        }

        return $wa;
    }

    public static function render(HtmlDocument $doc): string
    {
        $app   = Factory::getApplication();
        $theme = Theme::fromTemplate($app->getTemplate(true));

        return (new Renderer($doc, $app, $theme))->render();
    }
}
