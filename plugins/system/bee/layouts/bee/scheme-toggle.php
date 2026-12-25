<?php

/**
 * Bee - light / dark switch.
 */

use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;
?>
<button type="button" class="bee-icon-btn bee-scheme-toggle" data-bee-scheme-toggle aria-label="<?php echo Text::_('PLG_SYSTEM_BEE_TOGGLE_SCHEME'); ?>">
    <svg class="bee-scheme-toggle-dark" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M20 14.5A8 8 0 1 1 9.5 4a6.5 6.5 0 0 0 10.5 10.5z" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linejoin="round"/></svg>
    <svg class="bee-scheme-toggle-light" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><circle cx="12" cy="12" r="4" fill="none" stroke="currentColor" stroke-width="1.75"/><path d="M12 2v2M12 20v2M2 12h2M20 12h2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"/></svg>
</button>
