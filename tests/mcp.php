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

use PsMcpServerDeps\Mcp\Capability\Discovery\DocBlockParser;
use PsMcpServerDeps\Mcp\Capability\Discovery\SchemaGenerator;
use Tecnoacquisti\CookieChoices\Modern\Mcp\ConsentTool;

require 'config/config.inc.php';

function checkConsentTool($condition, $case)
{
    if (!$condition) {
        throw new RuntimeException($case);
    }
}

$module = Module::getInstanceByName('artcokiechoicespro');
checkConsentTool($module instanceof ArtCokiechoicespro, 'Module missing');
if (PHP_VERSION_ID < 80100 || version_compare(_PS_VERSION_, '8.2.0', '<')) {
    checkConsentTool(!$module->isMcpCompliant() && !class_exists(ConsentTool::class, false), 'Legacy guard');
    exit("Legacy guard OK\n");
}

checkConsentTool($module->isMcpCompliant(), 'Compatibility');
$tool = new ConsentTool();
checkConsentTool($tool->getConsentSettings(2) === ['status' => 'invalid_arguments'], 'Unexpected shop argument');
$server = Module::getInstanceByName('ps_mcp_server');
if (!$server || !$server->isEnabledForShopContext() || !$module->isEnabledForShopContext()) {
    checkConsentTool($tool->getConsentSettings() === ['status' => 'unavailable'], 'Disabled integration');
    exit("Disabled integration OK\n");
}

$method = new ReflectionMethod($tool, 'getConsentSettings');
$schema = (new SchemaGenerator(new DocBlockParser()))->generate($method);
checkConsentTool($schema === ['type' => 'object', 'additionalProperties' => false], 'Input schema');
$metadata = $method->getAttributes(PrestaShop\Module\PsMcpServer\Server\Attributes\PsMcpTool::class)[0]->newInstance();
checkConsentTool($metadata->name === 'get_consent_settings' && $metadata->annotations->readOnlyHint
    && !$metadata->annotations->destructiveHint && $metadata->annotations->idempotentHint
    && !$metadata->annotations->openWorldHint, 'Tool annotations');

$shop = Context::getContext()->shop;
$result = $tool->getConsentSettings();
checkConsentTool(array_keys($result) === ['status', 'id_shop', 'categories', 'media_blocking', 'custom_domain_count', 'font_modes']
    && $result['status'] === 'ok' && $result['id_shop'] === (int) $shop->id, 'Response scope');
checkConsentTool($result['categories'][0] === ['key' => 'necessary', 'required' => true], 'Required category');
foreach ($result['categories'] as $category) {
    checkConsentTool(array_keys($category) === ['key', 'required'] && is_bool($category['required']), 'Category fields');
}
foreach ($result['media_blocking'] as $value) {
    checkConsentTool(is_bool($value), 'Media switch');
}
foreach ($result['font_modes'] as $value) {
    checkConsentTool(in_array($value, ['off', 'local', 'block'], true), 'Font mode');
}

try {
    foreach ([Shop::CONTEXT_ALL, Shop::CONTEXT_GROUP] as $context) {
        Shop::setContext($context, (int) $shop->id_shop_group);
        checkConsentTool($tool->getConsentSettings() === ['status' => 'unavailable'], 'Ambiguous shop');
    }
} finally {
    Shop::setContext(Shop::CONTEXT_SHOP, (int) $shop->id);
}
checkConsentTool($result === $tool->getConsentSettings(), 'Repeat read');
echo "Consent settings OK\n";
