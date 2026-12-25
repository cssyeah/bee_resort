<?php

/**
 * @package     Bee Framework
 * @license     GNU General Public License version 2 or later
 */

namespace Joomla\Plugin\System\Bee\Field;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\Field\ListField;
use Joomla\CMS\Form\Form;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;

\defined('_JEXEC') or die;

/**
 * Layouts of the template: layouts/<name>.php, as in Bee 1 (folder="sublayouts": layouts/sublayouts/<name>.php).
 *
 *     <field name="layout" type="BeeLayout" editable="true" />
 *     <field name="sublayout" type="BeeLayout" folder="sublayouts"><option value="">...</option></field>
 *
 * editable="true": "Edit layout" / "New layout" buttons and a CodeMirror (PHP) dialog (users allowed to
 * edit template files only, as in com_templates). Files are read and saved by LayoutFiles (com_ajax).
 */
class BeeLayoutField extends ListField
{
    protected $type = 'BeeLayout';

    protected function getOptions()
    {
        $options = parent::getOptions();
        $theme   = AdminContext::theme($this->form);

        // folder="sublayouts": the sublayouts (layouts/sublayouts/<name>.php), else the layouts.
        if ((string) ($this->element['folder'] ?? '') === 'sublayouts') {
            foreach ((array) ($theme ? $theme->manifest()['sublayouts'] ?? [] : []) as $name => $title) {
                $options[] = HTMLHelper::_('select.option', $name, Text::_((string) $title));
            }

            return $options;
        }

        $layouts = (array) ($theme ? $theme->manifest()['layouts'] ?? [] : []);
        $titles  = array_count_values(array_map(static fn ($l) => mb_strtolower((string) ($l['title'] ?? '')), $layouts));

        foreach ($layouts as $name => $layout) {
            $title = Text::_((string) ($layout['title'] ?? ucfirst($name)));

            // Two layouts with the same title: the file name tells them apart.
            if (($titles[mb_strtolower((string) ($layout['title'] ?? ''))] ?? 0) > 1) {
                $title .= ' (' . $name . '.php)';
            }

            $options[] = HTMLHelper::_('select.option', $name, $title);
        }

        return $options;
    }

    protected function getInput()
    {
        $input = parent::getInput();
        $user  = Factory::getApplication()->getIdentity();

        if ((string) ($this->element['editable'] ?? '') !== 'true' || !$user || !$user->authorise('core.admin')) {
            return $input;
        }

        $template = basename((string) $this->form->getValue('template'));

        // The code editor, built like any Joomla editor field (CodeMirror, else a plain textarea).
        $editor = new Form('bee_layout_editor');
        $editor->load('<form><field name="bee_layout_source" type="editor" editor="codemirror|none" syntax="php" buttons="false" height="460px" filter="raw" /></form>');

        $theme = AdminContext::theme($this->form);

        Factory::getApplication()->getDocument()->addScriptOptions('bee.layouts', [
            'template' => $template,
            'url'      => Route::_('index.php?option=com_ajax&group=system&plugin=bee&format=json', false),
            'token'    => Session::getFormToken(),
            'field'    => $this->id,
            'editor'   => 'bee_layout_source',
            'create'   => $user->authorise('core.create', 'com_templates'),
            'delete'   => $user->authorise('core.delete', 'com_templates'),
            'files'    => $theme ? $theme->editableFiles() : [],
        ]);

        $e    = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $lang = Factory::getApplication()->getLanguage();
        $lang->load('plg_system_bee', JPATH_ADMINISTRATOR) || $lang->load('plg_system_bee', JPATH_PLUGINS . '/system/bee');

        // One dialog for every editable file: layouts, blocks, sublayouts (see LayoutFiles, layouts.js).
        return '<div class="bee-layout-pick">' . $input
            . ($user->authorise('core.create', 'com_templates')
                ? '<button type="button" class="bee-btn" data-layout-new><i class="bee-icon bee-icon-plus" aria-hidden="true"></i>' . $e(Text::_('PLG_SYSTEM_BEE_LAYOUT_NEW')) . '</button>'
                : '')
            . '</div>'
            . '<dialog class="bee-dialog" id="bee-layout-dialog" aria-labelledby="bee-layout-dialog-title">'
            . '<div class="bee-dialog-head"><h3 id="bee-layout-dialog-title" data-title></h3>'
            . '<button type="button" class="bee-dialog-close" data-close aria-label="' . $e(Text::_('JCLOSE')) . '">&times;</button></div>'
            . '<div class="bee-dialog-body">'
            . '<div class="bee-dialog-bar">'
            . '<select class="bee-input bee-dialog-file" data-file aria-label="' . $e(Text::_('PLG_SYSTEM_BEE_FILE_PICK')) . '"></select>'
            . '<span class="bee-chip" data-badge></span>'
            . ($user->authorise('core.create', 'com_templates')
                ? '<button type="button" class="bee-btn" data-duplicate><i class="bee-icon bee-icon-copy" aria-hidden="true"></i>' . $e(Text::_('PLG_SYSTEM_BEE_FILE_DUPLICATE')) . '</button>'
                : '')
            . '</div>'
            . '<label class="bee-dialog-name" data-name-row hidden><span class="bee-label">' . $e(Text::_('PLG_SYSTEM_BEE_FILE_NEW_NAME')) . '</span>'
            . '<span class="bee-dialog-name-field"><code data-prefix></code><input type="text" class="bee-input" data-name maxlength="60" spellcheck="false" autocomplete="off"><code>.php</code></span>'
            . '<small>' . $e(Text::_('PLG_SYSTEM_BEE_LAYOUT_FILE_DESC')) . '</small></label>'
            . '<div class="bee-dialog-path"><span data-path></span> <small>' . $e(Text::_('PLG_SYSTEM_BEE_FILE_NOTE')) . '</small></div>'
            . '<div class="bee-dialog-editor">' . $editor->getInput('bee_layout_source') . '</div>'
            . '<p class="bee-dialog-error" role="alert" data-error hidden></p>'
            . '</div>'
            . '<div class="bee-dialog-foot">'
            . '<button type="button" class="bee-btn is-danger" data-reset hidden></button>'
            . '<span class="bee-dialog-spacer"></span>'
            // Joomla's order: Save, Save & Close, Cancel
            . '<button type="button" class="bee-btn is-primary" data-save><i class="bee-icon bee-icon-floppy-disk" aria-hidden="true"></i>' . $e(Text::_('PLG_SYSTEM_BEE_LAYOUT_SAVE')) . '</button>'
            . '<button type="button" class="bee-btn" data-save-close><i class="bee-icon bee-icon-check" aria-hidden="true"></i>' . $e(Text::_('PLG_SYSTEM_BEE_LAYOUT_SAVE_CLOSE')) . '</button>'
            . '<button type="button" class="bee-btn" data-close><i class="bee-icon bee-icon-xmark" aria-hidden="true"></i>' . $e(Text::_('JCANCEL')) . '</button>'
            . '</div></dialog>';
    }
}
