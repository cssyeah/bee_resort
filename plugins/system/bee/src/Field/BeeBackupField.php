<?php

/**
 * @package     Bee Framework
 * @license     GNU General Public License version 2 or later
 */

namespace Joomla\Plugin\System\Bee\Field;

use Joomla\CMS\Form\FormField;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/**
 * Backup tab of a Bee style (added by the plugin to every Bee template, below Menu Assignment): export the settings
 * of the style to a file, import a file, reset to the template defaults. Server side: Template\StyleSettings;
 * buttons: media/js/admin/style-settings.js (data-bee-style). The field holds no value.
 */
class BeeBackupField extends FormField
{
    protected $type = 'BeeBackup';

    public function renderField($options = [])
    {
        $e = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

        // A new style has no saved settings yet.
        if ((int) $this->form->getValue('id') < 1) {
            return '<div class="control-group"><div class="bee-heading"><h3>' . $e(Text::_('PLG_SYSTEM_BEE_BACKUP_HEADING')) . '</h3>'
                . $e(Text::_('PLG_SYSTEM_BEE_BACKUP_SAVE_FIRST')) . '</div></div>';
        }

        $block = static fn (string $kind, string $icon, string $action, string $button) => '<section class="bee-backup-block is-' . $kind . '">'
            . '<div class="bee-backup-icon" aria-hidden="true"><i class="bee-icon ' . $icon . '"></i></div>'
            . '<div class="bee-backup-text">'
            . '<h3 class="bee-backup-title">' . $e(Text::_('PLG_SYSTEM_BEE_BACKUP_' . strtoupper($kind))) . '</h3>'
            . '<p class="bee-backup-desc">' . Text::_('PLG_SYSTEM_BEE_BACKUP_' . strtoupper($kind) . '_DESC') . '</p>'
            . '</div>'
            . '<button type="button" class="bee-btn' . ($kind === 'reset' ? ' is-destructive' : '') . '" data-bee-style="' . $action . '">'
            . '<i class="bee-icon ' . ($kind === 'reset' ? 'bee-icon-rotate-left' : $icon) . '" aria-hidden="true"></i>' . $e(Text::_($button)) . '</button>'
            . '</section>';

        // Section title and description as every other tab (note field with class bee-heading), then the blocks.
        return '<div class="control-group"><div class="bee-heading"><h3>' . $e(Text::_('PLG_SYSTEM_BEE_BACKUP_HEADING')) . '</h3>'
            . $e(Text::_('PLG_SYSTEM_BEE_BACKUP_INTRO')) . '</div></div>'
            . '<div class="bee-backup">'
            . $block('export', 'bee-icon-file-export', 'export', 'PLG_SYSTEM_BEE_BACKUP_EXPORT_BUTTON')
            . $block('import', 'bee-icon-file-import', 'import', 'PLG_SYSTEM_BEE_BACKUP_IMPORT_BUTTON')
            . $block('reset', 'bee-icon-triangle-exclamation', 'reset', 'PLG_SYSTEM_BEE_BACKUP_RESET_BUTTON')
            . '<p class="bee-backup-status" data-bee-style-status role="status"></p>'
            . '</div>';
    }

    protected function getInput()
    {
        return '';
    }
}
