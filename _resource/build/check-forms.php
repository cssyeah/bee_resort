<?php

/**
 * Bee Resort - checks that the admin forms keep the demo values. Read only: loads the form of every flex layout module,
 * filters and validates its values like "Save" does, and lists what would change.
 *
 *     php _resource/build/check-forms.php cards      (one layout per run: Joomla keeps sub forms by name)
 */

error_reporting(E_ALL & ~E_DEPRECATED);
ini_set('display_errors', '1');

define('_JEXEC', 1);
define('JPATH_BASE', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'administrator');
$_SERVER += ['REQUEST_URI' => '/', 'SCRIPT_NAME' => '/administrator/index.php', 'REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'];
$_SERVER['HTTP_HOST'] = 'localhost';
require JPATH_BASE . '/includes/defines.php';
require JPATH_BASE . '/includes/framework.php';
define('JPATH_COMPONENT', JPATH_ADMINISTRATOR . '/components/com_modules');

use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\Registry\Registry;

$container = Factory::getContainer();

foreach (['session', 'JSession', 'session.web', \Joomla\CMS\Session\Session::class, \Joomla\Session\Session::class, \Joomla\Session\SessionInterface::class] as $key) {
    $container->alias($key, 'session.cli');
}

$app = $container->get(\Joomla\CMS\Application\AdministratorApplication::class);
Factory::$application = $app;
$app->createExtensionNamespaceMap();
$lang = $container->get(\Joomla\CMS\Language\LanguageFactoryInterface::class)->createLanguage('en-GB', false);
$app->loadLanguage($lang);
Factory::$language = $lang;
$doc = $container->get(\Joomla\CMS\Document\FactoryInterface::class)->createDocument('html');
$app->loadDocument($doc);
Factory::$document = $doc;
$app->loadIdentity($container->get(\Joomla\CMS\User\UserFactoryInterface::class)->loadUserById(0));
$db = $container->get('DatabaseDriver');

\Joomla\CMS\HTML\HTMLHelper::addIncludePath(JPATH_LIBRARIES . '/src/HTML/Helpers');
$bad   = 0;
$count = [];

/** Values that the browser sends for the drawn form: name => value. */
function sent(string $html): array
{
    $dom = new DOMDocument();
    @$dom->loadHTML('<?xml encoding="utf-8"?><body>' . $html . '</body>');
    $xpath = new DOMXPath($dom);
    $out   = [];

    foreach ($xpath->query('//*[@name][not(ancestor::template)]') as $n) {
        $name = $n->getAttribute('name');

        if ($n->nodeName === 'textarea') {
            $out[$name] = $n->textContent;
        } elseif ($n->nodeName === 'select') {
            $list = [];
            foreach ($xpath->query('.//option[@selected]', $n) as $o) {
                $list[] = $o->getAttribute('value');
            }
            $first = $xpath->query('.//option', $n)->item(0);
            $out[$name] = $n->hasAttribute('multiple') ? implode(',', $list) : ($list[0] ?? ($first ? $first->getAttribute('value') : ''));
        } elseif ($n->nodeName === 'input' && (!\in_array($n->getAttribute('type'), ['radio', 'checkbox'], true) || $n->hasAttribute('checked'))) {
            $out[$name] = $n->getAttribute('value');
        }
    }

    return $out;
}

function stored(array $values, string $prefix): array
{
    $out = [];

    foreach ($values as $key => $value) {
        if (\is_array($value) && array_is_list($value)) {
            $out[$prefix . "[$key][]"] = implode(',', $value);
        } elseif (\is_array($value)) {
            $out += stored($value, $prefix . "[$key]");
        } else {
            $out[$prefix . "[$key]"] = (string) $value;
        }
    }

    return $out;
}

foreach ($db->setQuery("SELECT id, title, params FROM #__modules WHERE module = 'mod_bee_flex_layout' AND client_id = 0")->loadObjectList() as $module) {
    $params = json_decode($module->params, true);
    [$template, $layout] = explode('|', $params['flexstyle']);

    if ($layout !== ($argv[1] ?? 'cards')) {
        continue;
    }

    $xml = simplexml_load_file(JPATH_ROOT . "/templates/$template/flexlayout/$layout/config.xml");
    $xml->fields->attributes()->name ? $xml->fields->attributes()->name = 'styleconfig' : $xml->fields->addAttribute('name', 'styleconfig');
    // The same form as StyleConfigField of the module.
    $form = new Form('tmp');
    $form->setDatabase($db);
    $form->load(new SimpleXMLElement('<form><fields name="jform"><fields name="params">' . $xml->fields->asXML() . '</fields></fields></form>'));
    $form->bind(['jform' => ['params' => ['styleconfig' => $params['styleconfig']]]]);
    $html = '';

    foreach ($form->getFieldsets() as $fieldset) {
        $html .= $form->renderFieldset($fieldset->name);
    }

    $sent = sent($html);

    foreach (stored($params['styleconfig'], 'jform[params][styleconfig]') as $name => $value) {
        // The media field adds the size of a local image after "#".
        if (trim(str_replace("\r", '', $sent[$name] ?? '(no field)')) !== trim($value) && !($value === '' && !isset($sent[$name]))) {
            $bad++;
            echo "[$layout] {$module->title} ", substr($name, 26), ': ', mb_substr($value, 0, 60), ' => ', mb_substr($sent[$name] ?? '(no field)', 0, 60), PHP_EOL;
        }
    }

    $count[$layout] = ($count[$layout] ?? 0) + 1;
}

echo json_encode($count), PHP_EOL, $bad, ' differences', PHP_EOL;
