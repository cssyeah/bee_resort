<?php

/**
 * @package     Bee Framework
 * @license     GNU General Public License version 2 or later
 */

namespace Joomla\Plugin\System\Bee\Field;

use Joomla\CMS\Language\Text;
use Joomla\Plugin\System\Bee\Feature\Addons;

\defined('_JEXEC') or die;

/**
 * Add-ons list (Advanced Settings > Add-ons): name, status, Edit; a dialog adds / edits one (name, CSS files,
 * JS files: one path per line). The CSS / JS files of the add-ons folders are given to the dialog as suggestions.
 *
 *     <field name="addons" type="BeeAddons" filter="raw" />
 */
class BeeAddonsField extends BeeComponentField
{
    protected $type = 'BeeAddons';

    protected string $tag = 'bee-addons';

    public function renderField($options = [])
    {
        foreach (
            [
                'PLG_SYSTEM_BEE_ADDON_NAME', 'PLG_SYSTEM_BEE_ADDON_STATUS', 'PLG_SYSTEM_BEE_ADDON_ADD', 'PLG_SYSTEM_BEE_ADDON_EDIT',
                'PLG_SYSTEM_BEE_ADDON_ON', 'PLG_SYSTEM_BEE_ADDON_OFF', 'PLG_SYSTEM_BEE_ADDON_EMPTY', 'PLG_SYSTEM_BEE_ADDON_UNTITLED',
                'PLG_SYSTEM_BEE_ADDON_CSS', 'PLG_SYSTEM_BEE_ADDON_JS', 'PLG_SYSTEM_BEE_ADDON_HINT', 'PLG_SYSTEM_BEE_ADDON_FOUND', 'PLG_SYSTEM_BEE_ADDON_SAVE', 'PLG_SYSTEM_BEE_ADDON_JQUERY', 'PLG_SYSTEM_BEE_ADDON_JQUERY_DESC',
                'PLG_SYSTEM_BEE_ADDON_DELETE', 'PLG_SYSTEM_BEE_ADDON_DELETE_CONFIRM', 'PLG_SYSTEM_BEE_ADDON_NEW_TITLE',
                'PLG_SYSTEM_BEE_ADDON_EDIT_TITLE', 'PLG_SYSTEM_BEE_ADDON_NEED_NAME', 'PLG_SYSTEM_BEE_ADDON_NEED_FILE', 'JCLOSE', 'JCANCEL',
            ] as $key
        ) {
            Text::script($key);
        }

        return parent::renderField($options);
    }

    protected function getInput()
    {
        $this->value = json_encode(Addons::rows($this->value));

        return parent::getInput();
    }

    protected function attributes(): array
    {
        $theme = AdminContext::theme($this->form);

        return [
            'data-files' => json_encode([
                'css' => $theme ? Addons::files($theme, 'css') : [],
                'js'  => $theme ? Addons::files($theme, 'js') : [],
            ]),
        ];
    }
}
