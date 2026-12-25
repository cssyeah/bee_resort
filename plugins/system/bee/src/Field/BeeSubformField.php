<?php

/**
 * @package     Bee Framework
 * @license     GNU General Public License version 2 or later
 */

namespace Joomla\Plugin\System\Bee\Field;

use Joomla\CMS\Form\Field\SubformField;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/**
 * Joomla's subform, laid out like the other wide Bee fields: title and description above, the table below
 * over the whole width (Layouts tab > Layout per menu item).
 *
 *     <field name="layout_assign" type="BeeSubform" multiple="true" layout="joomla.form.field.subform.repeatable-table" ... />
 */
class BeeSubformField extends SubformField
{
    protected $type = 'BeeSubform';

    public function renderField($options = [])
    {
        if (!empty($options['hiddenLabel']) || $this->hidden) {
            return parent::renderField($options);
        }

        $label       = $this->element['label'] ? '<h3 class="bee-field-title" id="' . $this->id . '-lbl">' . Text::_((string) $this->element['label']) . '</h3>' : '';
        $description = $this->description ? '<p class="bee-field-desc">' . Text::_($this->description) . '</p>' : '';

        return '<div class="bee-wide-field bee-subform">' . $label . $description . $this->getInput() . '</div>';
    }
}
