<?php

/**
 * @package     Bee Framework
 * @license     GNU General Public License version 2 or later
 */

namespace Joomla\Plugin\System\Bee\Field;

\defined('_JEXEC') or die;

/**
 * Google font picker. The font list is fetched by the admin only when the picker is opened;
 * the frontend never reads it (family / category / weights are saved in the param).
 *
 *     <field name="font_body" type="BeeFont" label="..." filter="raw" />
 *
 * inherit="LANG_KEY" (name of another font, e.g. "Page") + inheritfield="font_body": empty means
 * "same as that font", not "system font" - the CSS falls back to it (var(--bee-font-heading, inherit)).
 * weightfield="fw_heading": the Font weight list of that font, kept to the weights the font has.
 */
class BeeFontField extends BeeComponentField
{
    protected $type = 'BeeFont';

    protected string $tag = 'bee-font';

    protected bool $wide = false;

    protected function attributes(): array
    {
        $attrs = [];

        // inherit="LANG_KEY" + inheritfield="font_body": empty = the other font.
        if ((string) ($this->element['inherit'] ?? '') !== '') {
            $attrs['data-inherit'] = \Joomla\CMS\Language\Text::_((string) $this->element['inherit']);
        }

        // weightfield="fw_base": that list only offers the weights of this font (admin/js/weights.js).
        foreach (['inheritfield' => 'data-inherit-field', 'weightfield' => 'data-weight-field'] as $attr => $data) {
            if ((string) ($this->element[$attr] ?? '') !== '') {
                $attrs[$data] = preg_replace('/[^a-z0-9_]/i', '', (string) $this->element[$attr]);
            }
        }

        return $attrs;
    }
}
