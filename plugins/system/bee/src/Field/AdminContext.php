<?php

/**
 * @package     Bee Framework
 * @license     GNU General Public License version 2 or later
 */

namespace Joomla\Plugin\System\Bee\Field;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Plugin\System\Bee\Template\Theme;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/**
 * Template style being edited in the admin, shared by the Bee fields.
 */
final class AdminContext
{
    private static ?Theme $theme = null;

    private static bool $assets = false;

    public static function theme(?Form $form = null): ?Theme
    {
        if (self::$theme) {
            return self::$theme;
        }

        $template = $form ? (string) $form->getValue('template') : '';
        $styleId  = $form ? (int) $form->getValue('id') : 0;

        if ($template === '') {
            $styleId = $styleId ?: Factory::getApplication()->getInput()->getInt('id', 0);
            $db      = Factory::getContainer()->get(DatabaseInterface::class);
            $query   = $db->getQuery(true)
                ->select($db->quoteName('template'))
                ->from($db->quoteName('#__template_styles'))
                ->where($db->quoteName('id') . ' = :id')
                ->bind(':id', $styleId, ParameterType::INTEGER);
            $template = (string) $db->setQuery($query)->loadResult();
        }

        if ($template === '' || !Theme::isBee($template)) {
            return null;
        }

        self::$theme = Theme::fromStyle($template, $styleId, new Registry());

        return self::$theme;
    }

    /**
     * Admin CSS / JS and the data the web components need, loaded once.
     */
    public static function loadAssets(?Form $form = null): void
    {
        if (self::$assets) {
            return;
        }

        self::$assets = true;

        $app = Factory::getApplication();
        $app->getLanguage()->load('plg_system_bee', JPATH_PLUGINS . '/system/bee');

        $doc = $app->getDocument();
        $wa  = $doc->getWebAssetManager();
        \Joomla\Plugin\System\Bee\Bee::assets($wa);
        $wa->useStyle('plg_system_bee.admin')->useScript('plg_system_bee.admin');

        // Admin UI typeface (admin only, the frontend never loads it).
        $doc->addHeadLink('https://fonts.googleapis.com', 'preconnect');
        $doc->addHeadLink('https://fonts.gstatic.com', 'preconnect', 'rel', ['crossorigin' => '']);
        $wa->registerAndUseStyle('plg_system_bee.admin.font', 'https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,400..600&display=swap', ['version' => false]);

        $theme    = self::theme($form);
        $manifest = $theme ? $theme->manifest() : [];

        // Google Fonts "From this site" that failed at the last compile (a save, or a page after a change).
        if ($theme && $theme->styleId) {
            \Joomla\Plugin\System\Bee\Feature\LocalFonts::notice(\Joomla\Plugin\System\Bee\Css\Compiler::read($theme->name, $theme->styleId));
        }
        ['sections' => $sections, 'layouts' => $layouts] = self::structure($manifest);

        $doc->addScriptOptions('bee.admin', [
            'tokens'   => array_values((array) ($manifest['colors']['tokens'] ?? [])),
            'custom'   => array_values((array) ($manifest['colors']['custom'] ?? ['custom-1', 'custom-2', 'custom-3', 'custom-4'])),
            'colors'   => [
                'light' => (object) ($manifest['colors']['light'] ?? []),
                'dark'  => (object) ($manifest['colors']['dark'] ?? []),
                'roles' => (object) ($manifest['colors']['roles'] ?? []),
            ],
            'sections' => (object) $sections,
            'space'    => (object) \Joomla\Plugin\System\Bee\Css\Scale::space($manifest),
            'layouts'  => (object) $layouts,
            'fonts'    => \Joomla\CMS\Uri\Uri::root(true) . '/' . \Joomla\Plugin\System\Bee\Bee::MEDIA . '/data/fonts.json',
            // Export / import / reset of the style (Overview).
            'style'    => $form ? (int) $form->getValue('id') : 0,
            'ajax'     => \Joomla\CMS\Router\Route::_('index.php?option=com_ajax&group=system&plugin=bee&format=json', false),
            'token'    => \Joomla\CMS\Session\Session::getFormToken(),
        ]);

        foreach (
            [
                'PLG_SYSTEM_BEE_LIGHT', 'PLG_SYSTEM_BEE_DARK', 'PLG_SYSTEM_BEE_PALETTE', 'PLG_SYSTEM_BEE_PALETTE_DESC',
                'PLG_SYSTEM_BEE_ROLES', 'PLG_SYSTEM_BEE_ROLES_DESC', 'PLG_SYSTEM_BEE_ROLES_MENU', 'PLG_SYSTEM_BEE_ROLES_DROPDOWN', 'PLG_SYSTEM_BEE_ROLE_DEFAULT', 'PLG_SYSTEM_BEE_PREVIEW', 'PLG_SYSTEM_BEE_RESET', 'PLG_SYSTEM_BEE_RESET_CONFIRM',
                'PLG_SYSTEM_BEE_GROUP_BRAND', 'PLG_SYSTEM_BEE_GROUP_BASE', 'PLG_SYSTEM_BEE_GROUP_STATUS', 'JCANCEL',
                'PLG_SYSTEM_BEE_PALETTES', 'PLG_SYSTEM_BEE_NEW_PALETTE', 'PLG_SYSTEM_BEE_PALETTE_NAME', 'PLG_SYSTEM_BEE_PALETTE_FROM', 'PLG_SYSTEM_BEE_CREATE', 'PLG_SYSTEM_BEE_PALETTE_NAME_TAKEN', 'PLG_SYSTEM_BEE_PALETTE_BASED_ON', 'PLG_SYSTEM_BEE_PALETTE_LIGHT_INFO', 'PLG_SYSTEM_BEE_PALETTE_DARK_INFO', 'PLG_SYSTEM_BEE_SITE_PALETTE', 'PLG_SYSTEM_BEE_SITE', 'PLG_SYSTEM_BEE_RESET_TO', 'PLG_SYSTEM_BEE_DELETE_PALETTE', 'PLG_SYSTEM_BEE_DELETE_PALETTE_CONFIRM', 'PLG_SYSTEM_BEE_SECTION_PALETTE',
                'PLG_SYSTEM_BEE_GROUP_CUSTOM', 'PLG_SYSTEM_BEE_CUSTOM_DESC', 'PLG_SYSTEM_BEE_CUSTOM_NAME', 'PLG_SYSTEM_BEE_CUSTOM_RENAME', 'PLG_SYSTEM_BEE_CUSTOM_SLOT', 'PLG_SYSTEM_BEE_ON', 'PLG_SYSTEM_BEE_COLOR_NAME_INVALID',
                'PLG_SYSTEM_BEE_PICKER_AREA', 'PLG_SYSTEM_BEE_PICKER_HUE', 'PLG_SYSTEM_BEE_PICKER_HEX', 'PLG_SYSTEM_BEE_PICKER_EYEDROPPER', 'PLG_SYSTEM_BEE_PICKER_COPY',
                'PLG_SYSTEM_BEE_FONT_SEARCH', 'PLG_SYSTEM_BEE_FONT_SYSTEM', 'PLG_SYSTEM_BEE_FONT_WEIGHTS', 'PLG_SYSTEM_BEE_FONT_PREVIEW',
                'PLG_SYSTEM_BEE_FONT_NONE', 'PLG_SYSTEM_BEE_FONT_SAME_DESC', 'PLG_SYSTEM_BEE_FONT_INHERIT', 'PLG_SYSTEM_BEE_FONT_GOOGLE', 'PLG_SYSTEM_BEE_FONT_PICK', 'PLG_SYSTEM_BEE_FONT_CHANGE', 'PLG_SYSTEM_BEE_FONT_DONE', 'PLG_SYSTEM_BEE_WEIGHT_MISSING', 'PLG_SYSTEM_BEE_FONT_LOADING',
                'PLG_SYSTEM_BEE_SECTION_CONTAINER', 'PLG_SYSTEM_BEE_SECTION_BG', 'PLG_SYSTEM_BEE_SECTION_COLOR',
                'PLG_SYSTEM_BEE_SECTION_SPACING', 'PLG_SYSTEM_BEE_SECTION_SETTINGS', 'PLG_SYSTEM_BEE_LAYOUT_EDIT', 'PLG_SYSTEM_BEE_LAYOUT_NEW', 'PLG_SYSTEM_BEE_FILE_EDIT', 'PLG_SYSTEM_BEE_FILE_LAYOUTS', 'PLG_SYSTEM_BEE_FILE_BLOCKS', 'PLG_SYSTEM_BEE_FILE_SUBLAYOUTS', 'PLG_SYSTEM_BEE_FILE_NEW', 'PLG_SYSTEM_BEE_FILE_CUSTOM', 'PLG_SYSTEM_BEE_FILE_ORIGINAL', 'PLG_SYSTEM_BEE_FILE_OWN', 'PLG_SYSTEM_BEE_FILE_RESET', 'PLG_SYSTEM_BEE_FILE_DELETE', 'PLG_SYSTEM_BEE_FILE_RESET_CONFIRM', 'PLG_SYSTEM_BEE_FILE_DELETE_CONFIRM', 'PLG_SYSTEM_BEE_FILE_RESET_DONE', 'PLG_SYSTEM_BEE_FILE_DELETED', 'PLG_SYSTEM_BEE_LAYOUT_SAVED', 'PLG_SYSTEM_BEE_LAYOUT_LOADING', 'PLG_SYSTEM_BEE_LAYOUT_ERROR_NAME', 'PLG_SYSTEM_BEE_SECTION_UNKNOWN', 'PLG_SYSTEM_BEE_CUSTOM_MARKUP', 'PLG_SYSTEM_BEE_CUSTOM_MARKUP_DESC', 'PLG_SYSTEM_BEE_LAYOUT_EMPTY', 'PLG_SYSTEM_BEE_POS_COMPONENT', 'PLG_SYSTEM_BEE_ELEMENT_LOGO', 'PLG_SYSTEM_BEE_SECTION_CLASS', 'PLG_SYSTEM_BEE_DEFAULT', 'PLG_SYSTEM_BEE_SECTION_CONFIGURE', 'PLG_SYSTEM_BEE_SECTION_TITLE', 'PLG_SYSTEM_BEE_SECTION_COLORS', 'PLG_SYSTEM_BEE_SECTION_LINK', 'PLG_SYSTEM_BEE_SECTION_LINK_HOVER', 'PLG_SYSTEM_BEE_SECTION_PT', 'PLG_SYSTEM_BEE_SECTION_PB', 'PLG_SYSTEM_BEE_SECTION_NO_PADDING', 'PLG_SYSTEM_BEE_SECTION_PADDING_DEFAULT', 'PLG_SYSTEM_BEE_SECTION_CLASS_HINT', 'PLG_SYSTEM_BEE_SECTION_COLORS_HINT', 'PLG_SYSTEM_BEE_SECTION_RESET', 'PLG_SYSTEM_BEE_SECTION_SAVE', 'PLG_SYSTEM_BEE_SECTION_RESULT', 'PLG_SYSTEM_BEE_SECTION_CUSTOMIZED', 'PLG_SYSTEM_BEE_STYLE_IMPORT_CONFIRM', 'PLG_SYSTEM_BEE_STYLE_RESET_CONFIRM', 'PLG_SYSTEM_BEE_STYLE_WORKING', 'PLG_SYSTEM_BEE_STYLE_DONE', 'PLG_SYSTEM_BEE_STYLE_EXPORTED', 'PLG_SYSTEM_BEE_SECTION_LAYOUT', 'PLG_SYSTEM_BEE_SECTION_LAYOUT_HINT', 'PLG_SYSTEM_BEE_SECTION_WIDTH', 'PLG_SYSTEM_BEE_SECTION_WIDTH_DEFAULT', 'PLG_SYSTEM_BEE_SECTION_WIDTH_FLUID', 'PLG_SYSTEM_BEE_SECTION_WIDTH_FLUSH', 'PLG_SYSTEM_BEE_SECTION_HEIGHT', 'PLG_SYSTEM_BEE_SECTION_HEIGHT_AUTO', 'PLG_SYSTEM_BEE_SECTION_HEIGHT_FULL', 'PLG_SYSTEM_BEE_SECTION_HIDE', 'PLG_SYSTEM_BEE_SECTION_HIDE_NONE', 'PLG_SYSTEM_BEE_SECTION_HIDE_MOBILE', 'PLG_SYSTEM_BEE_SECTION_HIDE_DESKTOP', 'PLG_SYSTEM_BEE_SECTION_IMAGE', 'PLG_SYSTEM_BEE_SECTION_TAB_LAYOUT', 'PLG_SYSTEM_BEE_SECTION_TAB_STYLE', 'PLG_SYSTEM_BEE_SECTION_BOX', 'PLG_SYSTEM_BEE_SECTION_IMAGE_HINT', 'PLG_SYSTEM_BEE_SECTION_BG_SIZE', 'PLG_SYSTEM_BEE_SECTION_BG_SIZE_COVER', 'PLG_SYSTEM_BEE_SECTION_BG_SIZE_CONTAIN', 'PLG_SYSTEM_BEE_SECTION_BG_SIZE_AUTO', 'PLG_SYSTEM_BEE_SECTION_BG_POSITION', 'PLG_SYSTEM_BEE_SECTION_BG_POS_CENTER', 'PLG_SYSTEM_BEE_SECTION_BG_POS_TOP', 'PLG_SYSTEM_BEE_SECTION_BG_POS_BOTTOM', 'PLG_SYSTEM_BEE_SECTION_BG_POS_LEFT', 'PLG_SYSTEM_BEE_SECTION_BG_POS_RIGHT', 'PLG_SYSTEM_BEE_SECTION_BG_POS_TOP_LEFT', 'PLG_SYSTEM_BEE_SECTION_BG_POS_TOP_RIGHT', 'PLG_SYSTEM_BEE_SECTION_BG_POS_BOTTOM_LEFT', 'PLG_SYSTEM_BEE_SECTION_BG_POS_BOTTOM_RIGHT', 'PLG_SYSTEM_BEE_SECTION_BG_REPEAT', 'PLG_SYSTEM_BEE_SECTION_BG_REPEAT_NO', 'PLG_SYSTEM_BEE_SECTION_BG_REPEAT_ALL', 'PLG_SYSTEM_BEE_SECTION_BG_REPEAT_X', 'PLG_SYSTEM_BEE_SECTION_BG_REPEAT_Y', 'PLG_SYSTEM_BEE_SECTION_BG_ATTACHMENT', 'PLG_SYSTEM_BEE_SECTION_BG_SCROLL', 'PLG_SYSTEM_BEE_SECTION_BG_FIXED', 'JCLOSE', 'PLG_SYSTEM_BEE_INHERIT',
                'PLG_SYSTEM_BEE_OVERVIEW_DEFAULT', 'PLG_SYSTEM_BEE_OVERVIEW_DEFAULT_DESC', 'PLG_SYSTEM_BEE_SECTIONS_OF', 'PLG_SYSTEM_BEE_NOT_IN_LAYOUT', 'PLG_SYSTEM_BEE_SHOW_ALL', 'PLG_SYSTEM_BEE_SCALE_TEXT',
            ] as $key
        ) {
            \Joomla\CMS\Language\Text::script($key);
        }
    }

    /**
     * Layouts for the Layouts tab (also returned after a layout file is saved): title and the frames of the
     * wireframe (sections of the page with their rows / columns of positions, see Theme::layoutInfo()).
     */
    public static function structure(array $manifest): array
    {
        $layouts = [];

        foreach ((array) ($manifest['layouts'] ?? []) as $name => $layout) {
            $layouts[$name] = [
                'title'  => (string) ($layout['title'] ?? ucfirst($name)),
                'frames' => array_values((array) ($layout['frames'] ?? [])),
            ];
        }

        return ['sections' => [], 'layouts' => $layouts];
    }
}
