<?php

/**
 * @package     Bee Framework
 * @license     GNU General Public License version 2 or later
 */

namespace Joomla\Plugin\System\Bee\Field;

use Joomla\CMS\Form\Field\ListField;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\Plugin\System\Bee\Feature\Sections;

\defined('_JEXEC') or die;

/**
 * A color of the palette (Colors tab): primary, base-200, custom-1... The style stores its name, so the
 * color follows the scheme (light / dark) and later changes in the Colors tab.
 *
 *     <field name="my_color" type="BeeToken" inherit="TPL_..._MY_COLOR_DEFAULT" />
 *
 * inherit: text of the empty option (default: "Default").
 */
class BeeTokenField extends ListField
{
    protected $type = 'BeeToken';

    protected function getOptions()
    {
        $theme    = AdminContext::theme($this->form);
        $manifest = $theme ? $theme->manifest() : [];
        $names    = (array) (json_decode((string) $this->form->getValue('colors', 'params', ''), true)['names'] ?? []);
        $inherit  = (string) $this->element['inherit'];
        $options  = [HTMLHelper::_('select.option', '', $inherit !== '' ? Text::_($inherit) : Text::_('PLG_SYSTEM_BEE_DEFAULT'))];

        foreach (Sections::tokens($manifest) as $token) {
            $options[] = HTMLHelper::_('select.option', $token, $this->label($token, $names));
        }

        return $options;
    }

    /**
     * "Base 200", "On primary", or the name given to a custom color in the Colors tab.
     */
    private function label(string $token, array $names): string
    {
        $on   = str_starts_with($token, 'on-');
        $name = $on ? substr($token, 3) : $token;
        $text = !empty($names[$name]) ? (string) $names[$name] : ucfirst(str_replace('-', ' ', preg_replace('/^bg$/', 'background', $name)));

        return $on ? Text::_('PLG_SYSTEM_BEE_ON') . ' ' . $text : $text;
    }
}
