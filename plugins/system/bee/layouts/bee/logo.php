<?php

/**
 * Bee - logo. Override: templates/<tpl>/html/layouts/bee/logo.php
 *
 * @var array $displayData
 */

\defined('_JEXEC') or die;

$d  = $displayData;
$e  = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
// Copy in the offcanvas head: no slogan, images not fetched before the panel opens.
$oc = !empty($d['offcanvas']);
$load = $oc ? 'loading="lazy"' : 'fetchpriority="high"';

if ($d['type'] === 'none') {
    return;
}
?>
<a class="bee-logo<?php echo !empty($d['mobile']) ? ' has-mobile' : ''; ?><?php echo $oc ? ' bee-offcanvas-logo' : ''; ?>" href="<?php echo $e($d['home']); ?>" aria-label="<?php echo $e($d['text']); ?>">
    <?php if ($d['type'] === 'image' && $d['image']) : ?>
        <img class="bee-logo-img<?php echo $d['imageDark'] ? ' bee-logo-img-light' : ''; ?>" src="<?php echo $e($d['image']); ?>" alt="<?php echo $e($d['text']); ?>" <?php echo $load; ?> decoding="async">
        <?php if ($d['imageDark']) : ?>
            <img class="bee-logo-img bee-logo-img-dark" src="<?php echo $e($d['imageDark']); ?>" alt="" aria-hidden="true" loading="lazy" decoding="async">
        <?php endif; ?>
    <?php else : ?>
        <span class="bee-logo-text"><?php echo $e($d['text']); ?></span>
        <?php if ($d['slogan'] && !$oc) : ?>
            <span class="bee-logo-slogan"><?php echo $e($d['slogan']); ?></span>
        <?php endif; ?>
    <?php endif; ?>
    <?php if (!empty($d['mobile'])) : ?>
        <img class="bee-logo-img bee-logo-mobile" src="<?php echo $e($d['mobile']); ?>" alt="<?php echo $e($d['text']); ?>" loading="lazy" decoding="async">
    <?php endif; ?>
</a>
