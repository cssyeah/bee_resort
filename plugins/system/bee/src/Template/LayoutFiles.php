<?php

/**
 * @package     Bee Framework
 * @license     GNU General Public License version 2 or later
 */

namespace Joomla\Plugin\System\Bee\Template;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Session\Session;
use Joomla\Filesystem\Exception\FilesystemException;
use Joomla\Filesystem\File;
use Joomla\Filesystem\Path;

\defined('_JEXEC') or die;

/**
 * Files of a Bee template that users can edit, as in Bee 1: layouts (layouts/<name>.php), blocks
 * (layouts/blocks/<name>.php) and sublayouts (layouts/sublayouts/<name>.php).
 *
 * What a user changes or creates is written to templates/<template>/custom/, at the same path as the original
 * (custom/layouts/blocks/header.php). Files there win over the template's own (Theme::dirs()), and a template
 * update never touches that folder: it is not in templateDetails.xml. "Reset" deletes the copy in custom/, the
 * original is used again.
 *
 * Same rules as Joomla's own template file editor (com_templates TemplateController / TemplateModel::save):
 * administrator only, CSRF token, "core.admin" to edit files ("core.create" for a new file, "core.delete" to
 * delete a file that has no original), paths checked with Path::check(), the file made 0644 before writing, a
 * clear message when the server cannot write (permissions / owner). A file with a PHP syntax error is refused,
 * so it never reaches the site.
 *
 * Called through com_ajax: administrator/index.php?option=com_ajax&group=system&plugin=bee&format=json&action=...
 */
final class LayoutFiles
{
    private const NAMES = [
        'layout'    => '/^[a-z][a-z0-9-]{0,40}$/',
        'block'     => '#^[a-z][a-z0-9-]{0,40}(/[a-z][a-z0-9-]{0,40})?$#',
        'sublayout' => '/^[a-z][a-z0-9-]{0,40}$/',
    ];

    public static function handle(): array
    {
        $app   = Factory::getApplication();
        $input = $app->getInput();
        $user  = $app->getIdentity();

        $app->getLanguage()->load('plg_system_bee', JPATH_ADMINISTRATOR)
            || $app->getLanguage()->load('plg_system_bee', JPATH_PLUGINS . '/system/bee');
        $app->getLanguage()->load('com_templates', JPATH_ADMINISTRATOR);

        if (!$app->isClient('administrator') || !$user || $user->guest) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        if (!Session::checkToken('get') && !Session::checkToken()) {
            throw new \RuntimeException(Text::_('JINVALID_TOKEN'), 403);
        }

        // Editing template files is reserved to "core.admin", like com_templates.
        if (!$user->authorise('core.admin')) {
            throw new \RuntimeException(Text::_('JLIB_APPLICATION_ERROR_EDIT_NOT_PERMITTED'), 403);
        }

        $template = basename((string) $input->getCmd('template', ''));

        if ($template === '' || !Theme::isBee($template)) {
            throw new \RuntimeException(Text::_('PLG_SYSTEM_BEE_LAYOUT_ERROR_TEMPLATE'), 400);
        }

        $theme = Theme::fromStyle($template, 0, new \Joomla\Registry\Registry());
        $kind  = (string) $input->getCmd('kind', 'layout');
        $name  = strtolower(trim((string) $input->getString('name', ''), '/'));

        if (!isset(self::NAMES[$kind])) {
            throw new \RuntimeException('Unknown file kind', 400);
        }

        $action = (string) $input->getCmd('action', '');
        $result = match ($action) {
            'load'  => self::load($theme, $kind, $name),
            'save'  => self::save($theme, $kind, $name, (string) $input->post->getRaw('source', ''), $input->post->getBool('create', false)),
            'reset' => self::reset($theme, $kind, $name),
            default => throw new \RuntimeException('Unknown action', 400),
        };

        // A file changed: every style of the template compiles again on its next page (Compiler::get()).
        if ($action !== 'load') {
            \Joomla\Plugin\System\Bee\Css\Compiler::invalidate($theme);
        }

        return $result;
    }

    /**
     * Source of a file (the copy in custom/ when there is one).
     */
    private static function load(Theme $theme, string $kind, string $name): array
    {
        $file = self::existing($theme, $kind, $name);

        return ['kind' => $kind, 'name' => $name, 'source' => (string) file_get_contents($file)] + self::state($theme, $kind, $name);
    }

    private static function save(Theme $theme, string $kind, string $name, string $source, bool $create): array
    {
        $user = Factory::getApplication()->getIdentity();

        if (!preg_match(self::NAMES[$kind], $name)) {
            throw new \RuntimeException(Text::_('PLG_SYSTEM_BEE_LAYOUT_ERROR_NAME'), 400);
        }

        if ($create && !$user->authorise('core.create', 'com_templates')) {
            throw new \RuntimeException(Text::_('JLIB_APPLICATION_ERROR_CREATE_RECORD_NOT_PERMITTED'), 403);
        }

        $exists = (bool) $theme->find(Theme::path($kind, $name));

        if ($create && $exists) {
            throw new \RuntimeException(Text::_('PLG_SYSTEM_BEE_LAYOUT_ERROR_EXISTS'), 409);
        }

        if (!$create && !$exists) {
            throw new \RuntimeException(Text::_('PLG_SYSTEM_BEE_LAYOUT_ERROR_NOT_FOUND'), 404);
        }

        // Same line endings as the core editor.
        $source = str_replace(["\r\n", "\r"], "\n", $source);
        $source = rtrim($source) . "\n";

        self::validate($theme, $source);

        if ($create) {
            $source = self::retitle($theme, $kind, $name, $source);
        }

        // Always written to custom/ of the style's template (a child template gets its own copy).
        $relative = Theme::path($kind, $name);
        $file     = Path::check($theme->customDir() . '/' . $relative);
        $dir      = \dirname($file);
        $own      = is_file($file);

        if ($own) {
            // As TemplateModel::save(): try to make the file writable, else explain why it is not.
            @chown($file, get_current_user());
            Path::setPermissions($file, '0644');

            if (!is_writable($file)) {
                $message = Text::_('COM_TEMPLATES_ERROR_SOURCE_FILE_NOT_WRITABLE') . ' '
                    . Text::sprintf('COM_TEMPLATES_FILE_PERMISSIONS', Path::getPermissions($file))
                    . (Path::isOwner($file) ? '' : ' ' . Text::_('COM_TEMPLATES_CHECK_FILE_OWNERSHIP'));

                throw new \RuntimeException($message, 500);
            }
        } else {
            // The nearest existing folder must be writable (File::write() creates the missing ones).
            for ($up = $dir; !is_dir($up) && \strlen($up) > \strlen(JPATH_SITE); $up = \dirname($up)) {
            }

            if (!is_writable($up)) {
                throw new \RuntimeException(Text::sprintf('PLG_SYSTEM_BEE_LAYOUT_ERROR_FOLDER', self::short($up), Path::getPermissions($up)), 500);
            }
        }

        try {
            File::write($file, $source);
        } catch (FilesystemException) {
            throw new \RuntimeException(Text::sprintf('COM_TEMPLATES_ERROR_FAILED_TO_SAVE_FILENAME', self::short($file)), 500);
        }

        if (!$own) {
            Path::setPermissions($file, '0644');
        }

        self::invalidate($file);

        $label = ['layout' => 'Layout', 'block' => 'Block', 'sublayout' => 'Sublayout'][$kind];

        return [
            'kind'    => $kind,
            'name'    => $name,
            'title'   => Theme::title($source, $label, basename($name)),
            'created' => $create,
            'path'    => self::short($file),
        ] + self::state($theme, $kind, $name) + self::structure($theme);
    }

    /**
     * Deletes the copy in custom/: the template's original is used again. A file that exists only in custom/
     * (made by the user) is deleted ("core.delete").
     */
    private static function reset(Theme $theme, string $kind, string $name): array
    {
        self::existing($theme, $kind, $name);

        $file  = Path::check($theme->customDir() . '/' . Theme::path($kind, $name));
        $state = self::state($theme, $kind, $name);

        if (!$state['custom']) {
            throw new \RuntimeException(Text::_('PLG_SYSTEM_BEE_FILE_ERROR_NOT_CUSTOM'), 400);
        }

        if (!$state['original'] && !Factory::getApplication()->getIdentity()->authorise('core.delete', 'com_templates')) {
            throw new \RuntimeException(Text::_('JLIB_APPLICATION_ERROR_DELETE_NOT_PERMITTED'), 403);
        }

        try {
            File::delete($file);
        } catch (FilesystemException) {
            throw new \RuntimeException(Text::sprintf('PLG_SYSTEM_BEE_FILE_ERROR_DELETE', self::short($file)), 500);
        }

        self::invalidate($file);

        $fresh = Theme::fromStyle($theme->name, 0, new \Joomla\Registry\Registry());

        return ['kind' => $kind, 'name' => $name, 'deleted' => !$state['original']]
            + self::state($fresh, $kind, $name) + self::structure($fresh);
    }

    /**
     * A new file made with "Duplicate" keeps the header of the file it comes from: when its title
     * ("Layout: ...") is already used by another file of the same kind, it gets one from its file name
     * (default-shop => "Default shop"), so the lists never show two identical names.
     */
    private static function retitle(Theme $theme, string $kind, string $name, string $source): string
    {
        $label = ['layout' => 'Layout', 'block' => 'Block', 'sublayout' => 'Sublayout'][$kind];
        $title = Theme::title($source, $label, basename($name));
        $taken = array_map(
            static fn ($f) => mb_strtolower($f['title']),
            array_filter($theme->editableFiles(), static fn ($f) => $f['kind'] === $kind && $f['name'] !== $name)
        );

        if (!\in_array(mb_strtolower($title), $taken, true)) {
            return $source;
        }

        $fresh = ucfirst(str_replace(['-', '/'], [' ', ' / '], $name));

        return preg_match('/^[\s*]*' . $label . ':\s*.+$/mi', $source)
            ? preg_replace('/^([\s*]*' . $label . ':\s*).+$/mi', '${1}' . addcslashes($fresh, '\\$'), $source, 1)
            : $source;
    }

    private static function existing(Theme $theme, string $kind, string $name): string
    {
        $file = preg_match(self::NAMES[$kind], $name) ? $theme->find(Theme::path($kind, $name)) : null;

        if (!$file) {
            throw new \RuntimeException(Text::_('PLG_SYSTEM_BEE_LAYOUT_ERROR_NOT_FOUND'), 404);
        }

        return $file;
    }

    /**
     * custom: a copy in custom/ of this template; original: a file of the template itself.
     */
    private static function state(Theme $theme, string $kind, string $name): array
    {
        $relative = Theme::path($kind, $name);
        $original = false;

        foreach ($theme->dirs() as $dir) {
            $original = $original || ($dir !== $theme->customDir() && is_file($dir . '/' . $relative));
        }

        return [
            'custom'   => is_file($theme->customDir() . '/' . $relative),
            'original' => $original,
            'target'   => 'templates/' . $theme->name . '/' . Theme::CUSTOM . '/' . $relative,
        ];
    }

    /**
     * Fresh file list and wireframes for the Layouts tab, without reloading the page.
     */
    private static function structure(Theme $theme): array
    {
        $fresh     = Theme::fromStyle($theme->name, 0, new \Joomla\Registry\Registry());
        $structure = \Joomla\Plugin\System\Bee\Field\AdminContext::structure($fresh->manifest());

        return [
            'files'   => $fresh->editableFiles(),
            'layouts' => (object) $structure['layouts'],
        ];
    }

    private static function short(string $path): string
    {
        return ltrim(substr($path, \strlen(JPATH_SITE)), '/');
    }

    private static function invalidate(string $file): void
    {
        if (\function_exists('opcache_invalidate')) {
            @opcache_invalidate($file, true);
        }
    }

    /**
     * Refuses what would break the site: a PHP syntax error, no direct-access guard, a block that does not exist.
     * (What a file does when it runs cannot be checked here: Renderer falls back to "default" on an error.)
     */
    private static function validate(Theme $theme, string $source): void
    {
        try {
            token_get_all($source, TOKEN_PARSE);
        } catch (\ParseError $e) {
            throw new \RuntimeException(Text::sprintf('PLG_SYSTEM_BEE_LAYOUT_ERROR_PHP', $e->getMessage(), $e->getLine()), 422);
        }

        if (!preg_match('/defined\s*\(\s*[\'"]_JEXEC[\'"]\s*\)\s*or\s+die/i', $source)) {
            throw new \RuntimeException(Text::_('PLG_SYSTEM_BEE_LAYOUT_ERROR_GUARD'), 422);
        }

        foreach ($theme->layoutInfo($source, 'file')['blocks'] as $block) {
            if (!$theme->find('layouts/blocks/' . $block . '.php')) {
                throw new \RuntimeException(Text::sprintf('PLG_SYSTEM_BEE_LAYOUT_ERROR_UNKNOWN', $block, implode(', ', $theme->blockNames())), 422);
            }
        }
    }
}
