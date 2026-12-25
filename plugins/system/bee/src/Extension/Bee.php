<?php

/**
 * @package     Bee Framework
 * @license     GNU General Public License version 2 or later
 */

namespace Joomla\Plugin\System\Bee\Extension;

use Joomla\CMS\Event\Model\AfterDeleteEvent;
use Joomla\CMS\Event\Model\AfterSaveEvent;
use Joomla\CMS\Event\Model\PrepareDataEvent;
use Joomla\CMS\Event\Model\PrepareFormEvent;
use Joomla\CMS\Event\Plugin\AjaxEvent;
use Joomla\CMS\Factory;
use Joomla\Database\ParameterType;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Database\DatabaseInterface;
use Joomla\Event\SubscriberInterface;
use Joomla\Plugin\System\Bee\Css\Compiler;
use Joomla\Plugin\System\Bee\Feature\Addons;
use Joomla\Plugin\System\Bee\Feature\CustomCss;
use Joomla\Plugin\System\Bee\Feature\GlobalSettings;
use Joomla\Plugin\System\Bee\Feature\LocalFonts;
use Joomla\Plugin\System\Bee\Feature\Optimizer;
use Joomla\Plugin\System\Bee\Feature\Sections;
use Joomla\Plugin\System\Bee\Template\LayoutFiles;
use Joomla\Plugin\System\Bee\Template\StyleSettings;
use Joomla\Plugin\System\Bee\Template\Theme;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/**
 * Bee Framework system plugin.
 *
 * Speed rule: the plugin does no work on frontend requests. A Bee template calls
 * Bee::render() itself; the plugin only reacts to admin events (forms, style save), and on the frontend
 * only when the page asked for it (Optimize CSS / JS).
 */
final class Bee extends CMSPlugin implements SubscriberInterface
{
    protected $autoloadLanguage = false;

    public static function getSubscribedEvents(): array
    {
        return [
            'onContentPrepareForm' => 'onContentPrepareForm',
            'onContentPrepareData' => 'onContentPrepareData',
            'onExtensionAfterSave' => 'onExtensionAfterSave',
            'onExtensionAfterDelete' => 'onExtensionAfterDelete',
            'onAjaxBee'            => 'onAjaxBee',
            'onAfterRender'        => 'onAfterRender',
        ];
    }

    /**
     * Admin requests: layout files of the Layouts tab (LayoutFiles), export / import / reset of a style (StyleSettings).
     * administrator/index.php?option=com_ajax&group=system&plugin=bee&format=json&action=load|save
     */
    public function onAjaxBee(AjaxEvent $event): void
    {
        $action = $this->getApplication()->getInput()->getCmd('action', '');

        $event->addResult(\in_array($action, StyleSettings::ACTIONS, true) ? StyleSettings::handle($action) : LayoutFiles::handle());
    }

    /**
     * Extra classes of the layout sections, then Optimize CSS / JS (Performance tab). Does nothing unless a
     * Bee template turned them on for this page (Renderer => Sections / Optimizer::enable()).
     */
    public function onAfterRender(): void
    {
        if (!Optimizer::active() && !Sections::active()) {
            return;
        }

        $app  = $this->getApplication();
        $body = Sections::process((string) $app->getBody());
        $app->setBody(Optimizer::active() ? Optimizer::process($body) : $body);
    }

    /**
     * Adds the Bee options: icon of site menu items, "Bee Extrafields" tab of site modules, Backup tab of styles.
     */
    public function onContentPrepareForm(PrepareFormEvent $event): void
    {
        if (!$this->getApplication()->isClient('administrator')) {
            return;
        }

        $form = $event->getForm();

        // Style of a Bee template (its form has the Bee admin field): the Backup tab, for every Bee template.
        if ($form->getName() === 'com_templates.style' && $form->getField('bee_admin', 'params')) {
            $this->loadLanguage('plg_system_bee', JPATH_PLUGINS . '/system/bee');
            $form->load('<form><fields name="params"><fieldset name="bee_backup" group="backup" accordion="false"'
                . ' label="PLG_SYSTEM_BEE_GROUP_BACKUP" addfieldprefix="Joomla\\Plugin\\System\\Bee\\Field">'
                . '<field name="bee_backup" type="BeeBackup" /></fieldset></fields></form>', false);

            return;
        }

        // Site modules ("com_modules.module"; administrator modules are "com_modules.module.admin"): extra
        // fields defined by the site template itself, see moduleFields().
        if ($form->getName() === 'com_modules.module') {
            $this->moduleFields($form);

            return;
        }

        if ($form->getName() !== 'com_menus.item') {
            return;
        }

        $data     = $event->getData();
        $clientId = \is_object($data) ? ($data->client_id ?? null) : ($data['client_id'] ?? null);

        if ($clientId === null) {
            $clientId = $this->getApplication()->getInput()->getInt('client_id', 0);
        }

        if ((int) $clientId !== 0) {
            return;
        }

        $this->loadLanguage('plg_system_bee', JPATH_PLUGINS . '/system/bee');
        Form::addFormPath(JPATH_PLUGINS . '/system/bee/forms');
        $form->loadFile('menuitem', false);
    }

    /**
     * Module fields of the template: a Bee template adds its own fields (tabs) to every site module with
     * templates/<template>/forms/module.xml, a normal Joomla form file (<fields name="params"><fieldset ...>).
     * The values are saved in the module params, and the template shows them in its module chrome
     * (html/layouts/chromes/bee.php). Labels come from the template language file (tpl_<template>.ini).
     *
     * The template is the default site template style. Files are looked up as for layouts (Theme::dirs()):
     * custom/forms/module.xml first, so a site can change the fields without touching the template, then the
     * template, then its parent. No file: nothing is added.
     */
    private function moduleFields(Form $form): void
    {
        $db    = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->select($db->quoteName('template'))
            ->from($db->quoteName('#__template_styles'))
            ->where([$db->quoteName('client_id') . ' = 0', $db->quoteName('home') . ' = ' . $db->quote('1')]);

        $template = (string) $db->setQuery($query, 0, 1)->loadResult();

        if ($template === '' || !Theme::isBee($template)) {
            return;
        }

        $theme = Theme::fromStyle($template, 0, new Registry());
        $file  = $theme->find('forms/module.xml');

        if (!$file) {
            return;
        }

        $language = $this->getApplication()->getLanguage();

        foreach (array_unique(array_filter([$theme->parent, $theme->name])) as $name) {
            $language->load('tpl_' . $name, JPATH_SITE) || $language->load('tpl_' . $name, JPATH_SITE . '/templates/' . $name);
        }

        $form->loadFile($file, false);
    }

    /**
     * Custom CSS editor of a Bee style: shows templates/<template>/custom/css/custom.css (CustomCss).
     * Data coming back from a failed save (an array from the session) is left as the user typed it.
     */
    public function onContentPrepareData(PrepareDataEvent $event): void
    {
        $data = $event->getData();

        if ($event->getContext() !== 'com_templates.style' || !\is_object($data) || !$this->getApplication()->isClient('administrator')) {
            return;
        }

        $template = (string) ($data->template ?? '');

        if ((int) ($data->client_id ?? 1) !== 0 || $template === '' || !Theme::isBee($template)) {
            return;
        }

        // The file, and its fingerprint: saving writes the editor only when it was changed (CustomCss::save()).
        $values = ['custom_css' => (string) CustomCss::read($template), 'custom_css_hash' => CustomCss::current($template)];

        // Add-ons: the shared list (custom/add-ons.json) and its fingerprint, as for the Custom CSS. No file yet:
        // the form keeps the list of the style, and saving it creates the file.
        $addons = Addons::read($template);

        if ($addons !== null) {
            $values['addons'] = $addons;
        }

        $values['addons_hash'] = Addons::current($template);

        // Performance, Custom code: the shared values (custom/settings.json) and their fingerprint. No file yet:
        // the form keeps the values of the style (the fingerprint is theirs), saving a change creates the file.
        $style = \is_object($data->params ?? null) ? (array) $data->params : (\is_array($data->params ?? null) ? $data->params : []);

        foreach (GlobalSettings::read($template) ?? [] as $key => $value) {
            $values[$key] = $value;
        }

        $values['global_hash'] = GlobalSettings::opened($template, $style);

        foreach ($values as $key => $value) {
            if (\is_array($data->params ?? null)) {
                $data->params[$key] = $value;
            } elseif (\is_object($data->params ?? null)) {
                $data->params->$key = $value;
            }
        }
    }

    /**
     * A Bee template style was deleted: its compiled files go, and the downloaded fonts only it used.
     */
    public function onExtensionAfterDelete(AfterDeleteEvent $event): void
    {
        $table = $event->getItem();

        if ($event->getContext() !== 'com_templates.style' || (int) ($table->client_id ?? 1) !== 0 || !Theme::isBee((string) ($table->template ?? ''))) {
            return;
        }

        try {
            Compiler::prune((string) $table->template);
        } catch (\Throwable $e) {
            $this->getApplication()->enqueueMessage('Bee: ' . $e->getMessage(), 'warning');
        }
    }

    /**
     * Compiles the style CSS as soon as a Bee template style is saved,
     * so the first frontend visitor does not pay for it.
     */
    public function onExtensionAfterSave(AfterSaveEvent $event): void
    {
        if ($event->getContext() !== 'com_templates.style') {
            return;
        }

        $table = $event->getItem();

        if ((int) ($table->client_id ?? 1) !== 0 || !Theme::isBee((string) $table->template)) {
            return;
        }

        // Performance, Custom code => templates/<template>/custom/settings.json, shared by the styles: written from
        // the values the form posted, only when they were changed (before the file is put over the params below).
        $globalWritten = false;

        try {
            $this->getApplication()->getLanguage()->load('plg_system_bee', JPATH_PLUGINS . '/system/bee');
            $posted = new Registry($table->params);

            [$globalWritten, $globalReplaced] = GlobalSettings::save((string) $table->template, $posted, (string) $posted->get('global_hash', ''));

            if ($globalReplaced) {
                $this->getApplication()->enqueueMessage(Text::_('PLG_SYSTEM_BEE_GLOBAL_REPLACED'), 'warning');
            }
        } catch (\Throwable $e) {
            $this->getApplication()->enqueueMessage('Bee: ' . $e->getMessage(), 'warning');
        }

        $theme = Theme::fromStyle((string) $table->template, (int) $table->id, new Registry($table->params));

        // Custom CSS => templates/<template>/custom/css/custom.css, shared by the styles: written only when the
        // editor was changed. The params keep neither the CSS nor its fingerprint: the file is the reference.
        try {
            $this->getApplication()->getLanguage()->load('plg_system_bee', JPATH_PLUGINS . '/system/bee');

            if (CustomCss::save((string) $table->template, (string) $theme->params->get('custom_css', ''), (string) $theme->params->get('custom_css_hash', ''))) {
                $this->getApplication()->enqueueMessage(Text::_('PLG_SYSTEM_BEE_CUSTOM_CSS_REPLACED'), 'warning');
            }

            // Add-ons => templates/<template>/custom/add-ons.json, shared by the styles, written only when changed.
            if (Addons::save((string) $table->template, $theme->params->get('addons', ''), (string) $theme->params->get('addons_hash', ''))) {
                $this->getApplication()->enqueueMessage(Text::_('PLG_SYSTEM_BEE_ADDONS_REPLACED'), 'warning');
            }

            if (
                $theme->params->get('custom_css', '') !== '' || $theme->params->get('custom_css_hash', '') !== ''
                || ($theme->params->get('addons_hash', '') !== '' && is_file(Addons::file((string) $table->template)))
                || (new Registry($table->params))->get('global_hash', '') !== ''
            ) {
                $params = new Registry($table->params);
                $params->set('custom_css', '');
                $params->set('custom_css_hash', '');
                $params->set('global_hash', '');

                // The file is the reference once it exists: the style keeps no copy of the list.
                if (is_file(Addons::file((string) $table->template))) {
                    $params->set('addons', '');
                    $params->set('addons_hash', '');
                }

                $table->params = $params->toString();
                $table->store();
                $theme = Theme::fromStyle((string) $table->template, (int) $table->id, $params);
            }
        } catch (\Throwable $e) {
            $this->getApplication()->enqueueMessage('Bee: ' . $e->getMessage(), 'warning');
        }

        // Joined CSS / JS files are made again from the current files.
        Optimizer::clear();

        try {
            // Google Fonts "From this site" that could not be downloaded: say why (they still come from Google).
            LocalFonts::notice(Compiler::compile($theme));
        } catch (\Throwable $e) {
            $this->getApplication()->enqueueMessage('Bee: ' . $e->getMessage(), 'warning');
        }

        // A shared setting changed (fonts source...): the other styles of the template are compiled again too.
        if ($globalWritten) {
            try {
                $db    = Factory::getContainer()->get('DatabaseDriver');
                $query = $db->getQuery(true)
                    ->select($db->quoteName(['id', 'params']))
                    ->from($db->quoteName('#__template_styles'))
                    ->where($db->quoteName('template') . ' = :template')
                    ->where($db->quoteName('client_id') . ' = 0')
                    ->where($db->quoteName('id') . ' != :id')
                    ->bind(':template', $table->template)
                    ->bind(':id', $table->id, ParameterType::INTEGER);

                foreach ($db->setQuery($query)->loadObjectList() as $style) {
                    Compiler::compile(Theme::fromStyle((string) $table->template, (int) $style->id, new Registry($style->params)));
                }
            } catch (\Throwable $e) {
                $this->getApplication()->enqueueMessage('Bee: ' . $e->getMessage(), 'warning');
            }
        }
    }
}
