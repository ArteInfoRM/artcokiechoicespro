<?php
/**
 * 2009-2027 Tecnoacquisti.com
 *
 * @copyright 2009-2027 Arte e Informatica
 * @license   One Paid Licence By WebSite Using This Module. No Rent. No Sell. No Share.
 */

// Run via stdin in a local PrestaShop container with this module mounted.
if (PHP_SAPI !== 'cli' || !is_file('/.dockerenv')) {
    exit(1);
}
require 'config/config.inc.php';
require_once _PS_MODULE_DIR_ . 'artcokiechoicespro/artcokiechoicespro.php';

/** Stop after the actual save handler, before rendering unrelated panels. */
class CookieSwitchProbe extends ArtCokiechoicespro
{
    public function installConsentExportTab()
    {
        return true;
    }

    protected function renderForm()
    {
        return '';
    }

    protected function renderAdvForm()
    {
        return '';
    }

    protected function renderConsentLogForm()
    {
        return '';
    }

    public function displayConfirmation($message)
    {
        throw new RuntimeException('saved', 101);
    }

    public function displayError($message)
    {
        throw new RuntimeException('rejected', 102);
    }

    /** Use the real definitions, including conditional tracking vendors. */
    public function fields()
    {
        $tracking = new ReflectionMethod('ArtCokiechoicespro', 'trackingFields');
        if (PHP_VERSION_ID < 80100) {
            $tracking->setAccessible(true);
        }

        return array_merge(
            $this->getConfigAdv()['form']['input'],
            $tracking->invoke($this),
            $this->getConfigBasic()['form']['input'],
            $this->getConfigConsentLog()['form']['input']
        );
    }

    /** Read the values used to repopulate the advanced settings. */
    public function values()
    {
        return $this->getConfigAdvValues();
    }
}

$context = Context::getContext();
$module = new CookieSwitchProbe();
$files = glob(_PS_ROOT_DIR_ . '/admin*/themes/default/template/helpers/form/form.tpl');
if (count($files) !== 1 || !preg_match('~\{elseif\s+\$input\.type == \'switch\'\}(.*?)\{elseif ~s', file_get_contents($files[0]), $match)) {
    throw new LogicException('Cannot locate the HelperForm switch template.');
}

$key = 'ARTCOKIECHOICESPRO_BODY_BANNER';
$options = [];
foreach ($module->fields() as $input) {
    if ($input['type'] !== 'switch') {
        continue;
    }
    $name = $input['name'];
    foreach ([0, 1] as $current) {
        $context->smarty->assign(['input' => $input, 'fields_value' => [$name => $current]]);
        $dom = new DOMDocument();
        $dom->loadHTML($context->smarty->fetch('string:' . $match[1]), LIBXML_NONET | LIBXML_NOERROR);
        $values = [];
        $checked = [];
        foreach ($dom->getElementsByTagName('input') as $radio) {
            $values[] = $radio->getAttribute('value');
            if ($radio->hasAttribute('checked')) {
                $checked[] = $radio->getAttribute('value');
            }
        }
        sort($values);
        if ($values !== ['0', '1'] || $checked !== [(string) $current]) {
            throw new LogicException($name . ' rendered ' . json_encode($values) . ' checked ' . json_encode($checked));
        }
        $options[$name][$current] = $checked[0];
    }
}
if (!isset($options[$key], $options['ARTCOKIECHOICESPRO_CLEAR_GA'], $options['ARTCOKIECHOICESPRO_CONSENTMODE'])) {
    throw new LogicException('Missing mandatory switch.');
}
echo _PS_VERSION_ . ': ' . count($options) . " switches rendered\n";

// Exercise the real validation and storage path on a disposable DB transaction.
$context->controller = new class() {
    public $php_self = 'AdminModules';

    public function addCSS($path, $media)
    {
    }
};
$db = Db::getInstance();
// Keep uncommitted settings out of any shared query cache.
$db->disableCache();
$tables = "'" . pSQL(_DB_PREFIX_) . "configuration', '" . pSQL(_DB_PREFIX_) . "configuration_lang'";
if ((int) $db->getValue("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ($tables) AND ENGINE = 'InnoDB'") !== 2
    || !$db->execute('START TRANSACTION')) {
    throw new LogicException('A transactional local database is required.');
}
$initial = Configuration::get($key);
try {
    $base = ['submitAdv' => '1', 'ARTCOKIECHOICESPRO_MODE' => 'advanced'];
    foreach ($module->values() as $name => $value) {
        if (substr($name, -6) === '_COLOR') {
            $base[$name] = $value;
        }
    }
    foreach ($options as $name => $pair) {
        $base[$name] = $pair[0];
    }
    $expected = null;
    foreach ([$options[$key][1], '', 'false', '2', ['0'], $options[$key][0], null, $options[$key][1]] as $value) {
        $_POST = [$key => $value] + $base;
        if ($value === null) {
            // A missing control must preserve the previous setting.
            unset($_POST[$key]);
        }
        $valid = in_array($value, ['0', '1', null], true);
        try {
            $module->getContent();
            throw new LogicException('No validation outcome.');
        } catch (RuntimeException $result) {
            if ($result->getCode() !== ($valid ? 101 : 102)) {
                throw $result;
            }
        }
        $_POST = [];
        if ($valid && $value !== null) {
            $expected = $value;
        }
        Configuration::clearConfigurationCacheForTesting();
        Configuration::loadConfiguration();
        if ((string) $module->values()[$key] !== $expected) {
            throw new LogicException('Wrong value after reloading configuration.');
        }
    }
} finally {
    $db->execute('ROLLBACK');
}
Configuration::clearConfigurationCacheForTesting();
Configuration::loadConfiguration();
if (Configuration::get($key) !== $initial) {
    throw new LogicException('Configuration did not return to its initial state.');
}
echo "Save, rejection, reload and rollback passed.\n";
