<?php

/**
 * Bee Resort - error page. Static on purpose: no modules, no framework call, so it never fails twice.
 */

use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;

\defined('_JEXEC') or die;

/** @var Joomla\CMS\Document\ErrorDocument $this */

$code = (int) $this->error->getCode() ?: 500;
// Template CSS, the style's CSS and fonts, Custom CSS, light / dark: static.php (works for child templates too).
$page = (require __DIR__ . '/static.php')($this);

$this->setTitle($code . ' - ' . htmlspecialchars($this->error->getMessage(), ENT_QUOTES, 'UTF-8'));
?>
<!DOCTYPE html>
<html <?php echo $page['attrs']; ?>>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <jdoc:include type="metas" />
    <?php echo $page['head']; ?>
    <jdoc:include type="styles" />
</head>
<body class="bee-error">
    <main class="bee-error-box">
        <p class="bee-error-code"><?php echo $code; ?></p>
        <h1 class="bee-error-title"><?php echo htmlspecialchars($this->error->getMessage(), ENT_QUOTES, 'UTF-8'); ?></h1>
        <p><a class="btn btn-primary" href="<?php echo Uri::root(true); ?>/"><?php echo Text::_('JERROR_LAYOUT_HOME_PAGE'); ?></a></p>
        <?php if ($this->debug) : ?>
            <div class="bee-error-debug"><?php echo $this->renderBacktrace(); ?></div>
        <?php endif; ?>
    </main>
</body>
</html>
