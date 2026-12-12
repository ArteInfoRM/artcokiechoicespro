<?php
/**
 *  2009-2026 Tecnoacquisti.com
 *
 *  For support feel free to contact us on our website at http://www.arteinformatica.eu
 *
 *  @author    Arte e Informatica <shop@tecnoacquisti.com>
 *  @copyright 2009-2026 Arte e Informatica
 *  @license   One Paid Licence By WebSite Using This Module. No Rent. No Sell. No Share.
 *
 *  @version   1.0
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class ArtcokiechoicesproDisallowModuleFrontController extends ModuleFrontController
{
    protected $valid_token = false;

    public function __construct()
    {
        parent::__construct();

        $this->valid_token = md5(_COOKIE_KEY_ . $this->module->name) === Tools::getValue('token', '');

        $module = $this->module;
        if ($this->valid_token && $module instanceof ArtCokiechoicespro) {
            $preferences = ['necessary' => true, 'media' => false, 'fonts' => false];
            foreach ($module->getCookieCategoryKeys() as $key) {
                $preferences[$key] = false;
            }
            $values = [
                'displayCookieConsent' => 'n',
                'displayCookieConsentPreferences' => json_encode($preferences),
                'displayCookieConsentVersion' => $module->getConsentVersion(),
            ];
            $expires = strtotime('+6 months');
            foreach ($values as $name => $value) {
                setcookie($name, $value, $expires, '/', '', Tools::usingSecureMode());
                $_COOKIE[$name] = $value;
            }
        }
    }

    public function init()
    {
        $this->page_name = 'Disallow Cookies';
        parent::init();
    }

    public function initContent()
    {
        parent::initContent();

        $this->context->smarty->assign([
            'artcokiechoicespro_valid_token' => $this->valid_token,
            'artcokiechoicespro_home_url' => $this->context->link->getPageLink('index', true),
        ]);

        $this->setTemplate('module:artcokiechoicespro/views/templates/front/disallow-17.tpl');
    }
}
