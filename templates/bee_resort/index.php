<?php

/**
 * @package     Bee Resort
 * @license     GNU General Public License version 2 or later
 *
 * Everything is rendered by the Bee framework: layouts/shell.php => sections of the active layout (bee.json).
 */

use Joomla\CMS\Plugin\PluginHelper;
use Joomla\Plugin\System\Bee\Bee;

\defined('_JEXEC') or die;

/** @var Joomla\CMS\Document\HtmlDocument $this */

if (!PluginHelper::isEnabled('system', 'bee') || !class_exists(Bee::class)) {
    // Framework disabled: minimal but working page instead of an error.
    $this->getWebAssetManager()->useStyle('template.bee_resort');
    ?>
<!DOCTYPE html>
<html lang="<?php echo $this->language; ?>" dir="<?php echo $this->direction; ?>">
<head>
    <jdoc:include type="metas" />
    <jdoc:include type="styles" />
    <jdoc:include type="scripts" />
</head>
<body>
    <main class="container py-5">
        <jdoc:include type="message" />
        <jdoc:include type="component" />
    </main>
</body>
</html>
    <?php
    return;
}

echo Bee::render($this);
