<?php

/**
 * @package     Bee Framework
 * @license     GNU General Public License version 2 or later
 */

namespace Joomla\Plugin\System\Bee\Field;

\defined('_JEXEC') or die;

/**
 * Settings of the layout sections declared in bee.json (container, colors, spacing, class).
 *
 *     <field name="sections" type="BeeSections" layout_field="layout" filter="raw" />
 */
class BeeSectionsField extends BeeComponentField
{
    protected $type = 'BeeSections';

    protected string $tag = 'bee-sections';

    protected function attributes(): array
    {
        $layoutField = (string) ($this->element['layout_field'] ?? '') ?: 'layout';

        return ['data-layout-field' => preg_replace('/' . preg_quote($this->fieldname, '/') . '$/', $layoutField, $this->id)];
    }

    /**
     * The component, then Joomla's media field for the background image of the section dialog (sections.js),
     * in a <template>: never part of the form, its assets (media picker) loaded with the page.
     */
    protected function getInput()
    {
        return parent::getInput() . '<template id="' . $this->id . '-media">' . $this->mediaField() . '</template>';
    }

    private function mediaField(): string
    {
        try {
            $xml   = new \SimpleXMLElement('<field name="' . $this->fieldname . '_image" type="media" types="images" preview="true" preview_width="320" preview_height="160" />');
            // getInput() is protected and $field->input gives null in Joomla 6: a subclass renders it.
            $field = new class ($this->form) extends \Joomla\CMS\Form\Field\MediaField {
                public function html(): string
                {
                    return (string) $this->getInput();
                }
            };

            return $field->setup($xml, '') ? $field->html() : '';
        } catch (\Throwable $e) {
            // The dialog keeps its text input; the reason is left in the page source.
            return '<!-- bee: media field: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . ' -->';
        }
    }
}
