<?php
/**
 *  2009-2027 Tecnoacquisti.com
 *
 *  For support feel free to contact us on our website at http://www.tecnoacquisti.com
 *
 *  @author    Arte e Informatica <shop@tecnoacquisti.com>
 *  @copyright 2009-2027 Arte e Informatica
 *  @license   One Paid Licence By WebSite Using This Module. No Rent. No Sell. No Share.
 */
declare(strict_types=1);

namespace Tecnoacquisti\CookieChoices\Modern\Mcp;

use PrestaShop\Module\PsMcpServer\Server\Attributes\PsMcpSchema;
use PrestaShop\Module\PsMcpServer\Server\Attributes\PsMcpTool;
use PrestaShop\Module\PsMcpServer\Server\Attributes\PsMcpToolAnnotations;

if (!defined('_PS_VERSION_')) {
    exit;
}

final class ConsentTool
{
    #[PsMcpTool(
        name: 'get_consent_settings',
        title: 'Art Cookie Choices Pro - Read consent settings',
        description: 'List current shop consent categories, media blocking switches, custom domain count and font modes. No visitor choices or consent records.',
        annotations: new PsMcpToolAnnotations(
            readOnlyHint: true,
            destructiveHint: false,
            idempotentHint: true,
            openWorldHint: false
        ),
        meta: ['category' => 'configuration']
    )]
    #[PsMcpSchema(definition: ['type' => 'object', 'additionalProperties' => false])]
    public function getConsentSettings(): array
    {
        if (func_num_args() !== 0) {
            return ['status' => 'invalid_arguments'];
        }

        try {
            $shop = \Context::getContext()->shop;
            if (\Shop::getContext() !== \Shop::CONTEXT_SHOP || !\Validate::isLoadedObject($shop)
                || !$shop->active || $shop->deleted || (int) \Shop::getContextShopID() !== (int) $shop->id) {
                return ['status' => 'unavailable'];
            }

            $module = \Module::getInstanceByName('artcokiechoicespro');
            $server = \Module::getInstanceByName('ps_mcp_server');
            if (!$module instanceof \ArtCokiechoicespro || !$module->isEnabledForShopContext()
                || !$server || !$server->isEnabledForShopContext()) {
                return ['status' => 'unavailable'];
            }

            return ['status' => 'ok', 'id_shop' => (int) $shop->id] + $module->getConsentConfigurationSummary();
        } catch (\Throwable $error) {
            return ['status' => 'error'];
        }
    }
}
