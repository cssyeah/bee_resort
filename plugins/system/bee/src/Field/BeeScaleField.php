<?php

/**
 * @package     Bee Framework
 * @license     GNU General Public License version 2 or later
 */

namespace Joomla\Plugin\System\Bee\Field;

use Joomla\CMS\Form\Field\ListField;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\Plugin\System\Bee\Css\Scale;

\defined('_JEXEC') or die;

/**
 * A step of a preset scale (Elements tab): a dropdown of step names; never a typed value.
 *
 *     <field name="radius" type="BeeScale" scale="radius" />                                   global, '' = template default
 *     <field name="radius_btn" type="BeeScale" scale="radius" inherit="TPL_..._SAME_AS_GLOBAL" />  '' = follow the global one
 *     <field name="radius_card" type="BeeScale" scale="radius" inherit="..." follow="rounder" />  '' = one step rounder
 *     <field name="control_size" type="BeeScale" scale="control" />                            heights: 20px, 24px, ... 64px
 *
 * The <select> stays the form value; media/js/admin/scale.js lays a dropdown over it whose rows line up the step
 * name and its size (radius), or the height and its text size (controls). Its data:
 *
 *     data-bee-scale='{"kind": "radius", "follow": "default|global|rounder", "default": "md",
 *                      "steps": {"none": 0, ..., "pill": 9999}}'
 *     data-bee-scale='{"kind": "control", "follow": "default", "default": "40", "steps": {"40": 16, ...}}'  height => text px
 *
 * legacy="btn_shape": a style saved before the field existed shows its old button shape (square / pill).
 * A radius saved as a free size (Bee 2.0 beta: "8px") shows the nearest step.
 */
class BeeScaleField extends ListField
{
    protected $type = 'BeeScale';

    protected function getInput()
    {
        $manifest = $this->manifest();
        $control  = (string) $this->element['scale'] === 'control';

        if ($control) {
            $this->value = Scale::controlStep($manifest, $this->value);
        } else {
            $this->value = Scale::radiusStep($manifest, $this->value);

            if ($this->value === '' && (string) $this->element['legacy'] === 'btn_shape') {
                $this->value = ['square' => 'none', 'pill' => 'pill'][(string) $this->form->getValue('btn_shape', 'params')] ?? '';
            }
        }

        // What "" (first option) stands for: the template default, the global radius, or one step rounder.
        $follow = (string) $this->element['inherit'] === '' ? 'default' : ((string) $this->element['follow'] === 'rounder' ? 'rounder' : 'global');
        $steps  = [];

        if ($control) {
            foreach (Scale::control($manifest) as $h => $size) {
                $steps[(string) $h] = $size['fs'];
            }
        } else {
            $steps = Scale::radius($manifest);
        }

        $data = [
            'kind'    => $control ? 'control' : 'radius',
            'follow'  => $follow,
            'default' => Scale::default($manifest, $control ? 'control' : 'radius'),
            'steps'   => (object) $steps,
        ];

        $this->dataAttributes['data-bee-scale'] = json_encode($data);

        return parent::getInput();
    }

    protected function getOptions()
    {
        $manifest = $this->manifest();
        $control  = (string) $this->element['scale'] === 'control';
        $exclude  = array_filter(array_map('trim', explode(',', (string) $this->element['exclude'])));
        $labels   = [];

        if ($control) {
            foreach (Scale::control($manifest) as $h => $size) {
                $labels[(string) $h] = $h . 'px';
            }
        } else {
            foreach (Scale::radius($manifest) as $name => $px) {
                $labels[$name] = $px >= 9999 ? Text::_('PLG_SYSTEM_BEE_SCALE_PILL') : $name;
            }
        }

        $labels  = array_diff_key($labels, array_flip($exclude));
        $inherit = (string) $this->element['inherit'];
        $first   = $inherit !== ''
            ? Text::_($inherit)
            : Text::sprintf('PLG_SYSTEM_BEE_SCALE_DEFAULT', $labels[Scale::default($manifest, $control ? 'control' : 'radius')] ?? '');

        $options = [HTMLHelper::_('select.option', '', $first)];

        foreach ($labels as $name => $label) {
            $options[] = HTMLHelper::_('select.option', $name, $label);
        }

        return $options;
    }

    private function manifest(): array
    {
        $theme = AdminContext::theme($this->form);

        return $theme ? $theme->manifest() : [];
    }
}
