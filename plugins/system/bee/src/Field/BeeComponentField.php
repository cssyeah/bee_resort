<?php

/**
 * @package     Bee Framework
 * @license     GNU General Public License version 2 or later
 */

namespace Joomla\Plugin\System\Bee\Field;

use Joomla\CMS\Form\FormField;

\defined('_JEXEC') or die;

/**
 * Base of the fields rendered by a Bee web component: a hidden input holding JSON,
 * wrapped in the custom element which edits it.
 */
abstract class BeeComponentField extends FormField
{
    /**
     * Custom element name, e.g. bee-colors.
     */
    protected string $tag = '';

    /**
     * Full width (no label column).
     */
    protected bool $wide = true;

    public function renderField($options = [])
    {
        AdminContext::loadAssets($this->form);

        if (!$this->wide) {
            return parent::renderField($options);
        }

        $description = $this->description ? '<p class="bee-field-desc">' . \Joomla\CMS\Language\Text::_($this->description) . '</p>' : '';
        $label       = $this->element['label'] ? '<h3 class="bee-field-title">' . \Joomla\CMS\Language\Text::_((string) $this->element['label']) . '</h3>' : '';

        return '<div class="bee-wide-field">' . $label . $description . $this->getInput() . '</div>';
    }

    protected function getInput()
    {
        $value = \is_string($this->value) ? $this->value : json_encode($this->value ?: new \stdClass());
        $attrs = '';

        foreach ($this->attributes() as $name => $attr) {
            $attrs .= ' ' . $name . '="' . htmlspecialchars((string) $attr, ENT_QUOTES, 'UTF-8') . '"';
        }

        return '<' . $this->tag . $attrs . '>'
            . '<input type="hidden" name="' . $this->name . '" id="' . $this->id . '" value="' . htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8') . '">'
            . '</' . $this->tag . '>';
    }

    /**
     * Extra attributes of the custom element.
     */
    protected function attributes(): array
    {
        return [];
    }
}
