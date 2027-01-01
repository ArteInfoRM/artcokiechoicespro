<?php
/**
 *  2009-2027 Tecnoacquisti.com
 *
 *  For support feel free to contact us on our website at http://www.tecnoacquisti.com
 *
 *  @author    Arte e Informatica <shop@tecnoacquisti.com>
 *  @copyright 2009-2027 Arte e Informatica
 *  @license   One Paid Licence By WebSite Using This Module. No Rent. No Sell. No Share.
 *  @version   1.8.4
 */
use Tecnoacquisti\CookieChoices\LocalGoogleFonts;

if (!defined('_PS_VERSION_')) {
    exit;
}

if (PHP_VERSION_ID >= 80100 && version_compare(_PS_VERSION_, '8.2.0', '>=')) {
    require_once __DIR__ . '/src/Modern/Mcp/ConsentTool.php';
}

class ArtCokiechoicespro extends Module
{
    /** @var bool Prevent duplicate output when a layout repeats a hook. */
    private $bannerRendered = false;

    public function __construct()
    {
        $this->name = 'artcokiechoicespro';
        $this->tab = 'front_office_features';
        $this->version = '1.8.4';
        $this->author = 'Tecnoacquisti.com';
        $this->need_instance = 0;

        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = $this->l('PrestaShop Banner Cookiechoices (Eu Cookie Law) GDPR');
        $this->description = $this->l('Manage cookie preferences, tracking consent and preventive blocking of embedded content and external fonts.');

        $this->ps_versions_compliancy = ['min' => '1.7.0.0', 'max' => _PS_VERSION_];
    }

    public function isMcpCompliant()
    {
        return PHP_VERSION_ID >= 80100 && version_compare(_PS_VERSION_, '8.2.0', '>=');
    }

    /**
     * Return only policy settings, without visitor data or merchant-provided text.
     */
    public function getConsentConfigurationSummary()
    {
        $categories = [];
        foreach ($this->getCookieCategoriesForFront((int) $this->context->language->id) as $category) {
            $categories[] = ['key' => $category['key'], 'required' => $category['required']];
        }

        $media = [];
        foreach (array_keys($this->mediaServices()) as $key) {
            $media[strtolower($key)] = $this->mediaEnabled($key);
        }
        $hosts = $this->mediaHosts((string) Configuration::get('ACC_BLOCK_HOSTS'));
        $fonts = $this->fontModes();
        $providers = [];
        foreach (array_keys($this->fontProviders()) as $key) {
            $providers[strtolower($key)] = isset($fonts[$key]) ? $fonts[$key] : 'off';
        }

        return [
            'categories' => $categories,
            'media_blocking' => $media,
            'custom_domain_count' => $hosts === false ? null : count($hosts),
            'font_modes' => $providers,
        ];
    }

    private function mediaServices()
    {
        return [
            'YOUTUBE' => 'YouTube',
            'VIMEO' => 'Vimeo',
            'MAPS' => 'Google Maps',
            'FACEBOOK' => 'Facebook',
            'INSTAGRAM' => 'Instagram',
            'TIKTOK' => 'TikTok',
            'SPOTIFY' => 'Spotify',
            'CUSTOM' => $this->l('Custom domains'),
        ];
    }

    private function mediaLabels()
    {
        return [
            'TITLE' => $this->l('Placeholder title'),
            'MESSAGE' => $this->l('Placeholder message'),
            'ACCEPT' => $this->l('Consent button'),
            'MANAGE' => $this->l('Preferences button'),
        ];
    }

    private function mediaHosts($raw)
    {
        if (!is_string($raw) || strlen($raw) > 1024) {
            return false;
        }
        if (trim($raw) === '') {
            return [];
        }
        $hosts = array_map('trim', explode(',', strtolower($raw)));
        foreach ($hosts as $host) {
            if (strlen($host) > 253 || !preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/D', $host)) {
                return false;
            }
        }

        return array_unique($hosts);
    }

    private function mediaEnabled($key)
    {
        $value = Configuration::get('ACC_BLOCK_' . $key);

        return $value === false ? $key !== 'CUSTOM' : (bool) $value;
    }

    private function mediaRules()
    {
        $rules = [];
        foreach ($this->mediaServices() as $key => $label) {
            if (!$this->mediaEnabled($key)) {
                continue;
            }
            if ($key === 'CUSTOM') {
                foreach ($this->mediaHosts((string) Configuration::get('ACC_BLOCK_HOSTS')) ?: [] as $host) {
                    $rules[$host] = $host;
                }
            } elseif ($key === 'MAPS') {
                foreach (['com', 'it', 'fr', 'es', 'de', 'co.uk', 'pl', 'pt', 'nl', 'ro'] as $suffix) {
                    $rules['maps.google.' . $suffix] = $label;
                    $rules['google.' . $suffix . '/maps'] = $label;
                    $rules['www.google.' . $suffix . '/maps'] = $label;
                }
            } else {
                $domains = ['YOUTUBE' => ['youtube.com', 'youtube-nocookie.com', 'youtu.be'],
                    'VIMEO' => ['vimeo.com'], 'FACEBOOK' => ['facebook.com'], 'INSTAGRAM' => ['instagram.com'],
                    'TIKTOK' => ['tiktok.com'], 'SPOTIFY' => ['spotify.com']];
                foreach ($domains[$key] as $domain) {
                    $rules['*.' . $domain] = $label;
                }
            }
        }

        return $rules;
    }

    public function blocksYoutube()
    {
        return $this->mediaEnabled('YOUTUBE') && !$this->isSeoBotRequest();
    }

    private function mediaConfig()
    {
        $texts = [
            'TITLE' => $this->l('External content from {service}'),
            'MESSAGE' => $this->l('Allow external media to load this content. Providers may receive your IP address and use cookies.'),
            'ACCEPT' => $this->l('Allow all external media'),
            'MANAGE' => $this->l('Manage preferences'),
        ];
        foreach ($texts as $key => $default) {
            $value = Configuration::get('ACC_BLOCK_' . $key, (int) $this->context->language->id);
            if (is_string($value) && trim($value) !== '') {
                $texts[$key] = $value;
            }
        }

        return ['rules' => $this->mediaRules(), 'texts' => $texts];
    }

    private function fontProviders()
    {
        return [
            'GOOGLE' => 'Google Fonts',
            'MATERIAL' => 'Google Material Icons / Symbols',
            'AWESOME' => 'Font Awesome CDN',
            'ADOBE' => 'Adobe Fonts',
        ];
    }

    private function fontModes()
    {
        $modes = [];
        foreach ($this->fontProviders() as $key => $label) {
            $mode = Configuration::get('ACC_FONT_' . $key);
            if ($mode === 'block' || ($key === 'GOOGLE' && $mode === 'local')) {
                $modes[$key] = $mode;
            }
        }

        return $modes;
    }

    private function themeFontPath()
    {
        $shop = $this->context->shop;
        if (version_compare(_PS_VERSION_, '8.0.0', '<') || !$shop || !(int) $shop->id
            || (Shop::isFeatureActive() && Shop::getContext() !== Shop::CONTEXT_SHOP)) {
            return false;
        }
        $module = Module::getInstanceByName('tec_theme');
        if (!$module || !$module->active) {
            return false;
        }
        $id = (int) $shop->id;
        $bundle = (string) Configuration::get('TECTHEME_LOCAL_FONT_BUNDLE', null, (int) $shop->id_shop_group, $id);
        if (!preg_match('/^' . $id . ':[a-f0-9]{64}:([a-f0-9]{64})$/D', $bundle, $match)
            || !Validate::isThemeName($shop->theme_name)
            || !is_file(_PS_ALL_THEMES_DIR_ . $shop->theme_name . '/templates/_partials/tec-local-fonts.tpl')) {
            return '';
        }

        return 'tec_theme/fonts/' . $id . '/' . $match[1];
    }

    private function themeFontFaces($path)
    {
        if (!$path) {
            return [];
        }
        require_once __DIR__ . '/classes/LocalGoogleFonts.php';

        return (new LocalGoogleFonts())->readThemeFaces(_PS_IMG_DIR_ . $path);
    }

    private function fontFields(&$fields, &$values)
    {
        $modes = $this->fontModes();
        $options = [
            ['id' => 'off', 'name' => $this->l('Disabled')],
            ['id' => 'block', 'name' => $this->l('Wait for external font consent')],
        ];
        foreach ($this->fontProviders() as $key => $label) {
            $choices = $options;
            if ($key === 'GOOGLE') {
                $choices[] = ['id' => 'local', 'name' => $this->l('Local cache')];
            }
            $name = 'ACC_FONT_' . $key;
            $values[$name] = isset($modes[$key]) ? $modes[$key] : 'off';
            $fields[] = [
                'type' => 'select', 'name' => $name, 'label' => $label,
                'options' => ['query' => $choices, 'id' => 'id', 'name' => 'name'],
                'desc' => $key === 'GOOGLE' ? $this->l('Covers direct links and inline CSS. Check separate stylesheets and JavaScript kits independently. Leave disabled for fonts already hosted locally.') : '',
            ];
            if ($key === 'GOOGLE') {
                $path = $this->themeFontPath();
                if ($path !== false) {
                    $fields[] = [
                        'type' => 'free', 'name' => 'acc_theme_notice',
                    ];
                    $values['acc_theme_notice'] = $this->themeFontFaces($path)
                        ? $this->l('Tec Theme provides local fonts for this shop. Local cache reuses matching variants. Keep consent blocking enabled for other external fonts if needed.')
                        : $this->l('Tec Theme is active but no usable local fonts were found for this shop. Cookiechoices settings still apply.');
                }
                $values['ACC_FONT_URLS'] = (string) Configuration::get('ACC_FONT_URLS');
                $fields[] = [
                    'type' => 'textarea', 'name' => 'ACC_FONT_URLS', 'rows' => 4,
                    'label' => $this->l('Google Fonts stylesheets'),
                    'desc' => $this->l('Local cache only. Enter up to eight HTTPS stylesheet URLs, one per line. Save to download fonts and licenses. Include every family and weight used by your theme.')
                        . ' https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap',
                ];
            }
        }
    }

    private function prepareFonts(&$values)
    {
        foreach ($this->fontProviders() as $key => $label) {
            $name = 'ACC_FONT_' . $key;
            $mode = Tools::getValue($name);
            if (!in_array($mode, ['off', 'block'], true) && !($key === 'GOOGLE' && $mode === 'local')) {
                return false;
            }
            $values[$name] = $mode;
        }
        $raw = Tools::getValue('ACC_FONT_URLS', '');
        if (!is_string($raw) || strlen($raw) > 16000) {
            return false;
        }
        require_once __DIR__ . '/classes/LocalGoogleFonts.php';
        $selection = [];
        foreach (explode("\n", $raw) as $line) {
            $url = trim($line);
            if ($url === '') {
                continue;
            }
            if (!preg_match(LocalGoogleFonts::stylesheetPattern(), $url)
                || !preg_match('~[?&]family=[A-Za-z0-9]~', $url) || preg_match('~[?&]text=~i', $url)) {
                return false;
            }
            $selection[$url] = ['type' => 'google', 'url' => $url];
        }
        if (count($selection) > 8) {
            return false;
        }
        $values['ACC_FONT_URLS'] = implode("\n", array_keys($selection));
        if ($values['ACC_FONT_GOOGLE'] === 'local') {
            if (!$selection || Shop::getContext() !== Shop::CONTEXT_SHOP || !$this->getPermission('configure')
                || !function_exists('openssl_random_pseudo_bytes')) {
                return false;
            }
            try {
                $cache = new LocalGoogleFonts();
                $values['ACC_FONT_BUNDLE'] = $cache->synchronize(
                    $selection,
                    _PS_IMG_DIR_ . $this->fontDirectory(),
                    $this->themeFontFaces($this->themeFontPath())
                );
            } catch (Exception $error) {
                return false;
            }
        }

        return true;
    }

    private function fontDirectory()
    {
        return 'artcokiechoicespro/fonts/' . (int) $this->context->shop->id;
    }

    private function localFontUrl()
    {
        $version = (string) Configuration::get('ACC_FONT_BUNDLE');
        if (Configuration::get('ACC_FONT_GOOGLE') !== 'local' || !preg_match('/^[a-f0-9]{64}$/D', $version)) {
            return '';
        }
        $path = $this->fontDirectory() . '/' . $version . '/fonts.css';

        return is_file(_PS_IMG_DIR_ . $path) ? __PS_BASE_URI__ . 'img/' . $path : '';
    }

    private function fontModeForUrl($url, $modes)
    {
        $url = str_replace(["\t", "\r", "\n", '\\'], ['', '', '', '/'], trim($url));
        if (!preg_match('~^(?:https?:)?//~i', $url)) {
            return '';
        }
        $host = strtolower(rtrim((string) parse_url($url, PHP_URL_HOST), '.'));
        $path = (string) parse_url($url, PHP_URL_PATH);
        if ($host === 'fonts.googleapis.com' || $host === 'fonts.gstatic.com') {
            $key = preg_match('~material(?:[+ ]|%20)*(?:icons|symbols)~i', $url) ? 'MATERIAL' : 'GOOGLE';
        } elseif (in_array($host, ['use.typekit.net', 'p.typekit.net', 'use.typekit.com'], true)) {
            $key = 'ADOBE';
        } elseif (in_array($host, ['use.fontawesome.com', 'kit.fontawesome.com', 'ka-f.fontawesome.com', 'kit-pro.fontawesome.com', 'maxcdn.bootstrapcdn.com', 'cdnjs.cloudflare.com', 'cdn.jsdelivr.net'], true)
            && (substr($host, -16) === '.fontawesome.com' || preg_match('~font-?awesome|fortawesome~i', $path))) {
            $key = 'AWESOME';
        } else {
            return '';
        }

        return isset($modes[$key]) ? $modes[$key] : '';
    }

    private function protectFontTag($tag, $modes)
    {
        if (preg_match('~^<style\b~i', $tag)) {
            // Keep unrelated CSS active. Only replace external URL tokens.
            return preg_replace_callback('~(/\*.*?\*/)|((?:@import\s+|url\(\s*)["\']?)((?:https?:)?//[^\s"\'()<>]+)~is', function ($token) use ($modes) {
                if (empty($token[3])) {
                    return $token[0];
                }
                $mode = $this->fontModeForUrl($token[3], $modes);
                if (!$mode) {
                    return $token[0];
                }

                return $token[2] . 'data:text/css,#acc-font-' . ($mode === 'local' ? 'local' : base64_encode($token[3]));
            }, $tag);
        }
        if (!preg_match('~^<link\s~i', $tag)) {
            return $tag;
        }

        return preg_replace_callback('~"[^"]*"|\'[^\']*\'|(\s)href\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)~i', function ($attr) use ($modes) {
            if (empty($attr[2])) {
                return $attr[0];
            }
            $url = html_entity_decode(trim($attr[2], '"\''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $mode = $this->fontModeForUrl($url, $modes);
            if (!$mode && preg_match('~^(?:https?:)?//fonts\.(?:googleapis|gstatic)\.com/?$~i', $url)
                && (isset($modes['MATERIAL']) || isset($modes['GOOGLE']))) {
                $mode = 'local';
            }
            if ($mode === 'local') {
                return '';
            }

            return $mode === 'block' ? $attr[1] . 'data-acc-font=' . $attr[2] : $attr[0];
        }, $tag);
    }

    private function saveMedia()
    {
        $values = [];
        foreach ($this->mediaServices() as $key => $label) {
            $name = 'ACC_BLOCK_' . $key;
            $value = Tools::getValue($name);
            if (!in_array($value, ['0', '1'], true)) {
                return false;
            }
            $values[$name] = $value;
        }
        $hosts = $this->mediaHosts(Tools::getValue('ACC_BLOCK_HOSTS'));
        if ($hosts === false || ($values['ACC_BLOCK_CUSTOM'] && !$hosts)) {
            return false;
        }
        $values['ACC_BLOCK_HOSTS'] = implode(',', $hosts);
        foreach ($this->mediaLabels() as $key => $label) {
            foreach ($this->context->controller->getLanguages() as $language) {
                $id = (int) $language['id_lang'];
                $value = Tools::getValue('ACC_BLOCK_' . $key . '_' . $id, '');
                if (!is_string($value) || Tools::strlen($value) > 240
                    || preg_match('/[<>\x00-\x1f{}]/', str_replace('{service}', '', $value))) {
                    return false;
                }
                $values['ACC_BLOCK_' . $key][$id] = trim($value);
            }
        }
        if (!$this->prepareFonts($values)) {
            return false;
        }
        foreach ($values as $name => $value) {
            if (!Configuration::updateValue($name, $value)) {
                return false;
            }
        }
        $this->incrementConsentVersionIfEnabled();

        return true;
    }

    private function renderMediaForm()
    {
        $fields = [];
        $values = [];
        $languages = $this->context->controller->getLanguages();
        foreach ($this->mediaServices() as $key => $label) {
            $name = 'ACC_BLOCK_' . $key;
            $fields[] = [
                'type' => 'switch', 'name' => $name, 'label' => $label, 'is_bool' => true,
                'values' => [
                    ['id' => $name . '_on', 'value' => 1, 'label' => $this->l('Enabled')],
                    ['id' => $name . '_off', 'value' => 0, 'label' => $this->l('Disabled')],
                ],
            ];
            $values[$name] = (int) $this->mediaEnabled($key);
        }
        $fields[] = [
            'type' => 'text', 'name' => 'ACC_BLOCK_HOSTS', 'label' => $this->l('Custom domains'),
            'maxlength' => 1024, 'desc' => $this->l('Exact iframe hosts separated by commas, e.g. player.example.com, media.example.org'),
        ];
        $values['ACC_BLOCK_HOSTS'] = Configuration::get('ACC_BLOCK_HOSTS');
        foreach ($this->mediaLabels() as $key => $label) {
            $name = 'ACC_BLOCK_' . $key;
            $fields[] = [
                'type' => 'text', 'name' => $name, 'label' => $label, 'lang' => true, 'maxlength' => 240,
                'desc' => $this->l('Leave blank for the default text. Use {service} for the provider name.'),
            ];
            foreach ($languages as $language) {
                $id = (int) $language['id_lang'];
                $values[$name][$id] = Configuration::get($name, $id);
            }
        }
        $this->fontFields($fields, $values);
        $helper = new HelperForm();
        $helper->module = $this;
        $helper->table = 'acc_media';
        $helper->show_toolbar = false;
        $helper->default_form_language = $this->context->language->id;
        $helper->submit_action = 'submitMedia';
        $helper->currentIndex = $this->context->link->getAdminLink('AdminModules', false) . '&configure=' . $this->name;
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->tpl_vars = ['fields_value' => $values, 'languages' => $languages, 'id_language' => $this->context->language->id];

        return $helper->generateForm([['form' => [
            'legend' => ['title' => $this->l('Preventive blocking')],
            'description' => $this->l('Enabled services wait for external media consent. Disabled services can load immediately.'),
            'input' => $fields, 'submit' => ['title' => $this->l('Save')],
        ]]]);
    }

    public function hookActionOutputHTMLBefore($params)
    {
        if (empty($params['html'])
            || $this->context->controller instanceof AdminController || $this->isSeoBotRequest()) {
            return;
        }
        $rules = $this->mediaRules();
        $fonts = $this->fontModes();
        if (!$fonts && (!$rules || stripos($params['html'], '<iframe') === false)) {
            return;
        }
        $theme = isset($fonts['GOOGLE']) && $fonts['GOOGLE'] === 'local' ? $this->themeFontPath() : false;
        $themeLoaded = false;
        // Keep script literals, comments and quoted attribute values intact.
        $tag = '(?:"[^"]*"|\'[^\']*\'|[^"\'<>]++)*';
        $pattern = '~<!--.*?-->|<(script|style|textarea|title)\b' . $tag . '>.*?</\1\s*>|<[a-z]' . $tag . '>~is';
        $result = preg_replace_callback($pattern, function ($match) use ($rules, $fonts, $theme, &$themeLoaded) {
            if ($theme && preg_match('~^<link\b[^>]*\shref=["\'][^"\']*/img/' . $theme . '/fonts\.css["\']~i', $match[0])
                && preg_match('~\srel=["\']stylesheet["\']~i', $match[0])) {
                $themeLoaded = true;
            }
            if ($fonts && !empty($match[0]) && preg_match('~^<(?:link|style)\b~i', $match[0])) {
                $filtered = $this->protectFontTag($match[0], $fonts);

                return is_string($filtered) ? $filtered : $match[0];
            }
            if (!preg_match('~^<iframe\s~i', $match[0])) {
                return $match[0];
            }

            $frame = preg_replace_callback('~"[^"]*"|\'[^\']*\'|(\s)(src|data-src|data-lazy-src)\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)~i', function ($attr) use ($rules) {
                if (empty($attr[2])) {
                    return $attr[0];
                }
                $url = html_entity_decode(trim($attr[3], '"\''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $url = str_replace(["\t", "\r", "\n", '\\'], ['', '', '', '/'], trim($url));
                $host = strtolower(rtrim((string) parse_url($url, PHP_URL_HOST), '.'));
                $path = (string) parse_url($url, PHP_URL_PATH);
                foreach ($rules as $rule => $service) {
                    if ($rule === $host || ($rule === $host . '/maps' && preg_match('~^/maps(?:/|$)~', $path))
                        || (substr($rule, 0, 2) === '*.' && substr('.' . $host, 1 - strlen($rule)) === substr($rule, 1))) {
                        return $attr[1] . 'data-acc-src=' . $attr[3];
                    }
                }

                return $attr[0];
            }, $match[0]);

            return is_string($frame) ? $frame : $match[0];
        }, $params['html']);
        if (is_string($result)) {
            if ($themeLoaded) {
                $url = $this->localFontUrl();
                $faces = $this->themeFontFaces($theme);
                $file = hash('sha256', implode('|', $faces)) . '.css';
                $relative = $this->fontDirectory() . '/' . Configuration::get('ACC_FONT_BUNDLE') . '/' . $file;
                if ($url && $faces && is_file(_PS_IMG_DIR_ . $relative)) {
                    $result = str_replace($url, __PS_BASE_URI__ . 'img/' . $relative, $result);
                }
            }
            $params['html'] = $result;
        }
    }

    private function trackingDefaults()
    {
        return [
            'MODE' => 'advanced',
            'GA4_ID' => '',
            'CLEAR_GA' => '1',
            'CLEAR_ADS' => '1',
            'CLEAR_META' => '1',
            'CLEAR_CLARITY' => '1',
            'MATOMO_MODE' => 'advanced',
            'CLEAR_MATOMO' => '1',
        ];
    }

    public function installTrackingSettings()
    {
        foreach ($this->trackingDefaults() as $key => $default) {
            $name = 'ARTCOKIECHOICESPRO_' . $key;
            if (Configuration::get($name) === false && !Configuration::updateValue($name, $default)) {
                return false;
            }
        }

        return true;
    }

    private function trackingSettings()
    {
        $settings = $this->trackingDefaults();
        foreach ($settings as $key => $default) {
            $value = Configuration::get('ARTCOKIECHOICESPRO_' . $key);
            if ($value !== false) {
                $settings[$key] = (string) $value;
            }
        }

        return $settings;
    }

    public function usesBasicConsent()
    {
        return $this->active && Configuration::get('ARTCOKIECHOICESPRO_MODE') === 'basic';
    }

    private function basicMeasurementId($manual)
    {
        if (Configuration::get('FREEGA4_ACTIVE')) {
            $module = Module::getInstanceByName('freega4');
            if ($module && $module->active) {
                if (!method_exists($module, 'consentMeasurementId')) {
                    return '';
                }
                $id = $module->consentMeasurementId();

                return $manual === '' || $manual === $id ? $id : '';
            }
        }

        return preg_match('/^G-[A-Z0-9]{4,32}$/D', $manual) ? $manual : '';
    }

    private function activeMatomo()
    {
        $module = Module::getInstanceByName('tec_matomo');

        return $module && $module->active && method_exists($module, 'usesCookieChoices') ? $module : false;
    }

    private function saveTrackingSettings()
    {
        $values = $this->trackingSettings();
        foreach ($values as $key => $current) {
            $value = Tools::getValue('ARTCOKIECHOICESPRO_' . $key, $current);
            if (!is_string($value)) {
                return false;
            }
            if ($key === 'MODE') {
                if (!in_array($value, ['advanced', 'basic'], true)) {
                    return false;
                }
            } elseif ($key === 'MATOMO_MODE') {
                if (!in_array($value, ['advanced', 'basic', 'cookieless'], true)) {
                    return false;
                }
            } elseif ($key === 'GA4_ID') {
                $value = strtoupper(trim($value));
                if ($value !== '' && !preg_match('/^G-[A-Z0-9]{4,32}$/D', $value)) {
                    return false;
                }
            } elseif (!in_array($value, ['0', '1'], true)) {
                return false;
            }
            $values[$key] = $value;
        }

        if ($values['MODE'] === 'basic' && (
            (int) Configuration::get('ARTCOKIECHOICESPRO_CONSENTMODE') !== 1
            || $this->getCookieCategoryActiveValue('analytics') !== 1
            || $this->basicMeasurementId($values['GA4_ID']) === ''
        )) {
            return false;
        }

        foreach ($values as $key => $value) {
            if (!Configuration::updateValue('ARTCOKIECHOICESPRO_' . $key, $value)) {
                return false;
            }
        }

        return true;
    }

    private function isBannerColour($value)
    {
        return is_string($value) && preg_match('/^#(?:[a-f0-9]{3}|[a-f0-9]{6})$/iD', $value);
    }

    private function bannerColours($submitted = false)
    {
        $colours = [
            'BANNER' => '#000000',
            'TEXT' => '#ffffff',
            'SHADOW' => '#000000',
            'BUTTON' => '#f77002',
            'BTEXT' => '#ffffff',
        ];
        foreach (array_keys($colours) as $key) {
            $name = 'ARTCOKIECHOICESPRO_' . $key . '_COLOR';
            $value = $submitted ? Tools::getValue($name) : Configuration::get($name);
            if ($this->isBannerColour($value)) {
                $colours[$key] = $value;
            } elseif ($submitted) {
                return false;
            }
        }

        return $colours;
    }

    private function bannerStyles()
    {
        return ['1', '2', '3', '4', '5', '6'];
    }

    private function bannerPositions()
    {
        return ['top', 'bottom', 'center', 'bottom-left', 'bottom-right'];
    }

    /** Use the classic layout for existing shops and unknown stored values. */
    private function bannerStyle()
    {
        $style = Configuration::get('ARTCOKIECHOICESPRO_BANNER_STYLE');

        return in_array($style, $this->bannerStyles(), true) ? $style : '1';
    }

    /** Normalize legacy entity-encoded labels before handing them to textContent. */
    private function bannerPlainText($text)
    {
        return html_entity_decode((string) $text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    private function bannerTexts()
    {
        $texts = [];
        foreach (['TEXT', 'LINKTXT', 'BUTTUMTXT', 'REJECT', 'CUSTOMIZE', 'SAVE_PREFS'] as $field) {
            $name = 'ARTCOKIECHOICESPRO_' . $field;
            foreach (Language::getLanguages(false) as $language) {
                $id = (int) $language['id_lang'];
                $value = Tools::getValue($name . '_' . $id, (string) Configuration::get($name, $id));
                if (!is_string($value) || Tools::strlen($value) > ($field === 'TEXT' ? 8000 : 512)
                    || !Validate::isCleanHtml($value)) {
                    return false;
                }
                $texts[$name][$id] = $value;
            }
        }

        return $texts;
    }

    private function validBasicConsentSettings()
    {
        $enabled = Tools::getValue('ARTCOKIECHOICESPRO_CONSENTMODE');

        return in_array($enabled, ['0', '1'], true)
            && (Configuration::get('ARTCOKIECHOICESPRO_MODE') !== 'basic'
                || ($enabled === '1' && Tools::getValue('ARTCOKIECHOICESPRO_CAT_ANALYTICS_ACTIVE') === '1'));
    }

    private function trackingFields()
    {
        $fields = [
            [
                'type' => 'select',
                'label' => $this->l('Google Consent Mode'),
                'name' => 'ARTCOKIECHOICESPRO_MODE',
                'options' => [
                    'query' => [
                        ['id' => 'advanced', 'name' => 'Advanced'],
                        ['id' => 'basic', 'name' => 'Basic'],
                    ],
                    'id' => 'id',
                    'name' => 'name',
                ],
                'desc' => $this->l('Basic loads GA4 only after analytics consent. Disable independent Google tags. Advanced uses your existing tags.'),
            ],
            [
                'type' => 'text',
                'name' => 'ARTCOKIECHOICESPRO_GA4_ID',
                'label' => $this->l('GA4 measurement ID (Basic)'),
                'maxlength' => 34,
                'placeholder' => 'G-XXXXXXXXXX',
                'class' => 'fixed-width-xl',
                'desc' => $this->l('Enable Consent Mode and Analytics. Leave blank for compatible Free GA4 or enter a G- ID.'),
            ],
        ];
        $vendors = ['GA' => 'Google Analytics', 'ADS' => 'Google Ads', 'META' => 'Meta Pixel', 'CLARITY' => 'Microsoft Clarity'];
        if ($this->activeMatomo()) {
            $fields[] = [
                'type' => 'select',
                'label' => $this->l('Matomo tracking mode'),
                'name' => 'ARTCOKIECHOICESPRO_MATOMO_MODE',
                'options' => [
                    'query' => [
                        ['id' => 'advanced', 'name' => $this->l('Advanced - track without cookies until consent')],
                        ['id' => 'basic', 'name' => $this->l('Basic - wait for Analytics consent')],
                        ['id' => 'cookieless', 'name' => $this->l('Cookieless - always track without cookies')],
                    ],
                    'id' => 'id',
                    'name' => 'name',
                ],
                'desc' => $this->l('Select Art Cookie Choices Pro in Matomo. This setting is independent of Google Consent Mode.'),
            ];
            $vendors['MATOMO'] = 'Matomo';
        }
        foreach ($vendors as $key => $vendor) {
            $name = 'ARTCOKIECHOICESPRO_CLEAR_' . $key;
            $fields[] = [
                'type' => 'switch',
                'label' => $this->l('Remove cookies on refusal or withdrawal') . ' - ' . $vendor,
                'name' => $name,
                'is_bool' => true,
                'values' => [
                    ['id' => $name . '_on', 'value' => 1, 'label' => $this->l('Enabled')],
                    ['id' => $name . '_off', 'value' => 0, 'label' => $this->l('Disabled')],
                ],
            ];
        }

        return $fields;
    }

    public function install()
    {
        $languages = Language::getLanguages(false);
        $artcookies_text = [];
        $artcookies_url = [];
        $artcookies_linktxt = [];
        $artcookies_buttomtxt = [];
        $artcookies_reject = [];
        $artcookies_customize = [];
        $artcookies_save_preferences = [];
        $category_labels = [];
        $category_descriptions = [];
        $privacy_notice_texts = $this->getDefaultPrivacyNoticeTexts();
        $interface_texts = $this->getDefaultInterfaceTexts();

        foreach ($languages as $lang) {
            $iso_code = isset($lang['iso_code']) ? Tools::strtolower((string) $lang['iso_code']) : 'en';
            $privacy_notice_text = isset($privacy_notice_texts[$iso_code]) ?
                $privacy_notice_texts[$iso_code] :
                $privacy_notice_texts['en'];
            $interface_text = isset($interface_texts[$iso_code]) ?
                $interface_texts[$iso_code] :
                $interface_texts['en'];

            $artcookies_text[$lang['id_lang']] = pSQL($privacy_notice_text);
            $artcookies_url[$lang['id_lang']] = pSQL('#');
            $artcookies_linktxt[$lang['id_lang']] = pSQL($interface_text['privacy_link']);
            $artcookies_buttomtxt[$lang['id_lang']] = pSQL($interface_text['accept']);
            $artcookies_reject[$lang['id_lang']] = pSQL($interface_text['reject']);
            $artcookies_customize[$lang['id_lang']] = pSQL($interface_text['customize']);
            $artcookies_save_preferences[$lang['id_lang']] = pSQL($interface_text['save_preferences']);

            foreach ($this->getDefaultCookieCategoryTexts() as $category_key => $category_default) {
                $category_labels[$category_key][$lang['id_lang']] = pSQL($category_default['label']);
                $category_descriptions[$category_key][$lang['id_lang']] = pSQL($category_default['description']);
            }
        }

        $this->_clearCache('artcookiechoices.tpl');

        return parent::install()
            && $this->installTrackingSettings()
            && Configuration::updateValue(Tools::strtoupper($this->name) . '_ACTIVE', '1')
            && Configuration::updateValue(Tools::strtoupper($this->name) . '_CONSENTMODE', '1')
            && Configuration::updateValue(Tools::strtoupper($this->name) . '_CONSENT_VERSION', '1')
            && Configuration::updateValue(Tools::strtoupper($this->name) . '_AUTO_CONSENT_VERSION', '1')
            && Configuration::updateValue(Tools::strtoupper($this->name) . '_CONSENT_LOG', '0')
            && Configuration::updateValue(Tools::strtoupper($this->name) . '_CONSENT_LOG_RETENTION', '12')
            && Configuration::updateValue(Tools::strtoupper($this->name) . '_EXTACTIVE', '0')
            && Configuration::updateValue(Tools::strtoupper($this->name) . '_PRIVACY_CMS', '0')
            && Configuration::updateValue(Tools::strtoupper($this->name) . '_BANNER_COLOR', '#000000')
            && Configuration::updateValue(Tools::strtoupper($this->name) . '_TEXT_COLOR', '#ffffff')
            && Configuration::updateValue(Tools::strtoupper($this->name) . '_SHADOW', '1')
            && Configuration::updateValue(Tools::strtoupper($this->name) . '_SHADOW_COLOR', '#000000')
            && Configuration::updateValue(Tools::strtoupper($this->name) . '_BUTTON_COLOR', '#f77002')
            && Configuration::updateValue(Tools::strtoupper($this->name) . '_BTEXT_COLOR', '#ffffff')
            && Configuration::updateValue(Tools::strtoupper($this->name) . '_TEXT', $artcookies_text)
            && Configuration::updateValue(Tools::strtoupper($this->name) . '_PRIVACY_EXT', $artcookies_url)
            && Configuration::updateValue(Tools::strtoupper($this->name) . '_LINKTXT', $artcookies_linktxt)
            && Configuration::updateValue(Tools::strtoupper($this->name) . '_BUTTUMTXT', $artcookies_buttomtxt)
            && Configuration::updateValue(Tools::strtoupper($this->name) . '_REJECT', $artcookies_reject)
            && Configuration::updateValue(Tools::strtoupper($this->name) . '_CUSTOMIZE', $artcookies_customize)
            && Configuration::updateValue(Tools::strtoupper($this->name) . '_SAVE_PREFS', $artcookies_save_preferences)
            && Configuration::updateValue(Tools::strtoupper($this->name) . '_TARGET', '_self')
            && Configuration::updateValue('ARTCOKIECHOICESPRO_BODY_BANNER', '0')
            && Configuration::updateValue('ARTCOKIECHOICESPRO_BANNER_STYLE', '1')
            && Configuration::updateValue(Tools::strtoupper($this->name) . '_POSITION', 'bottom')
            && Configuration::updateValue(Tools::strtoupper($this->name) . '_REVOKE', '0')
            && Configuration::updateValue(Tools::strtoupper($this->name) . '_SEO_PROTECTION', '1')
            && Configuration::updateValue(Tools::strtoupper($this->name) . '_SEO_BOTS', $this->getDefaultSeoBotList())
            && $this->installConsentLogTable()
            && $this->installConsentExportTab()
            && $this->installCookieCategoryConfiguration($category_labels, $category_descriptions)
            && $this->registerHook('actionOutputHTMLBefore')
            && $this->registerHook('displayHeader')
            && $this->registerHook('CookiesDisable')
            && $this->registerHook('displayFooterBefore')
            && $this->registerHook('displayFooter')
            && $this->registerHook('displayBeforeBodyClosingTag')
            && $this->registerHook('displayFooterAfter')
            && $this->registerHook('displayCustomerAccount');
    }

    public function uninstall()
    {
        foreach (array_keys($this->fontProviders() + ['URLS' => '', 'BUNDLE' => '']) as $key) {
            Configuration::deleteByName('ACC_FONT_' . $key);
        }
        foreach (array_keys($this->mediaServices() + $this->mediaLabels() + ['HOSTS' => '']) as $key) {
            Configuration::deleteByName('ACC_BLOCK_' . $key);
        }
        foreach ($this->trackingDefaults() as $key => $default) {
            Configuration::deleteByName('ARTCOKIECHOICESPRO_' . $key);
        }
        Configuration::deleteByName(Tools::strtoupper($this->name) . '_ACTIVE');
        Configuration::deleteByName(Tools::strtoupper($this->name) . '_CONSENTMODE');
        Configuration::deleteByName(Tools::strtoupper($this->name) . '_CONSENT_VERSION');
        Configuration::deleteByName(Tools::strtoupper($this->name) . '_AUTO_CONSENT_VERSION');
        Configuration::deleteByName(Tools::strtoupper($this->name) . '_CONSENT_LOG');
        Configuration::deleteByName(Tools::strtoupper($this->name) . '_CONSENT_LOG_RETENTION');
        Configuration::deleteByName(Tools::strtoupper($this->name) . '_EXTACTIVE');
        Configuration::deleteByName(Tools::strtoupper($this->name) . '_PRIVACY_CMS');
        Configuration::deleteByName(Tools::strtoupper($this->name) . '_BANNER_COLOR');
        Configuration::deleteByName(Tools::strtoupper($this->name) . '_TEXT_COLOR');
        Configuration::deleteByName(Tools::strtoupper($this->name) . '_SHADOW');
        Configuration::deleteByName(Tools::strtoupper($this->name) . '_SHADOW_COLOR');
        Configuration::deleteByName(Tools::strtoupper($this->name) . '_BUTTON_COLOR');
        Configuration::deleteByName(Tools::strtoupper($this->name) . '_BTEXT_COLOR');
        Configuration::deleteByName(Tools::strtoupper($this->name) . '_TEXT');
        Configuration::deleteByName(Tools::strtoupper($this->name) . '_PRIVACY_EXT');
        Configuration::deleteByName(Tools::strtoupper($this->name) . '_LINKTXT');
        Configuration::deleteByName(Tools::strtoupper($this->name) . '_BUTTUMTXT');
        Configuration::deleteByName(Tools::strtoupper($this->name) . '_REJECT');
        Configuration::deleteByName(Tools::strtoupper($this->name) . '_CUSTOMIZE');
        Configuration::deleteByName(Tools::strtoupper($this->name) . '_SAVE_PREFS');
        Configuration::deleteByName(Tools::strtoupper($this->name) . '_TARGET');
        Configuration::deleteByName(Tools::strtoupper($this->name) . '_LOADKJS');
        Configuration::deleteByName(Tools::strtoupper($this->name) . '_COMPRESS');
        Configuration::deleteByName('ARTCOKIECHOICESPRO_BODY_BANNER');
        Configuration::deleteByName('ARTCOKIECHOICESPRO_BANNER_STYLE');
        Configuration::deleteByName(Tools::strtoupper($this->name) . '_POSITION');
        Configuration::deleteByName(Tools::strtoupper($this->name) . '_DISABLE');
        Configuration::deleteByName(Tools::strtoupper($this->name) . '_REVOKE');
        Configuration::deleteByName(Tools::strtoupper($this->name) . '_SEO_PROTECTION');
        Configuration::deleteByName(Tools::strtoupper($this->name) . '_SEO_BOTS');
        $this->deleteCookieCategoryConfiguration();

        $this->deleteConsentLogTable();
        $this->uninstallConsentExportTab();

        return parent::uninstall();
    }

    /**
     * Load the configuration form
     */
    public function getContent()
    {
        $output = null;
        $outputadv = null;
        $output_consent_log = null;
        $active_1 = 'active';
        $active_2 = '';
        $active_3 = '';
        $active_4 = '';
        $active_5 = '';
        $mediaOutput = '';
        if (Tools::isSubmit('submitMedia')) {
            $active_1 = '';
            $active_5 = 'active';
            $mediaOutput = $this->saveMedia()
                ? $this->displayConfirmation($this->l('Settings updated'))
                : $this->displayError($this->l('Check the domains, placeholder text and font URLs. Local caching requires a single shop and downloadable fonts and licenses.'));
        }
        $this->installConsentExportTab();
        $this->context->controller->addCSS($this->_path . '/views/css/artcookiechoicespro.css', 'all');
        $this->context->smarty->assign('module_dir', $this->_path);
        $basic_setting = $this->renderForm();
        $advanced_setting = $this->renderAdvForm();
        $consent_log_setting = $this->renderConsentLogForm();

        $useSsl = (bool) Configuration::get('PS_SSL_ENABLED_EVERYWHERE') || (bool) Configuration::get('PS_SSL_ENABLED');
        $shop_base_url = $this->context->link->getBaseLink((int) $this->context->shop->id, $useSsl);

        $colours = Tools::isSubmit('submitAdv') ? $this->bannerColours(true) : [];
        $bannerStyle = Tools::getValue('ARTCOKIECHOICESPRO_BANNER_STYLE', $this->bannerStyle());
        $bodyBanner = Tools::getValue('ARTCOKIECHOICESPRO_BODY_BANNER', $this->useBodyBanner() ? '1' : '0');
        if (Tools::isSubmit('submitAdv') && !in_array($bodyBanner, ['0', '1'], true)) {
            $active_1 = '';
            $active_2 = 'active';
            $outputadv .= $this->displayError($this->l('Select a valid custom theme setting.'));
        } elseif (Tools::isSubmit('submitAdv') && !in_array($bannerStyle, $this->bannerStyles(), true)) {
            $active_1 = '';
            $active_2 = 'active';
            $outputadv .= $this->displayError($this->l('Select a valid banner style.'));
        } elseif ($colours === false) {
            $active_1 = '';
            $active_2 = 'active';
            $outputadv .= $this->displayError($this->l('Choose valid banner colours.'));
        } elseif (Tools::isSubmit('submitAdv') && !$this->saveTrackingSettings()) {
            $active_1 = '';
            $active_2 = 'active';
            $outputadv .= $this->displayError($this->l('Invalid tracking settings. Check the mode, GA4 ID and Analytics category.'));
        } elseif (Tools::isSubmit('submitAdv')) {
            $active_1 = '';
            $active_2 = 'active';
            $artcookies_url = [];
            $languages = Language::getLanguages(false);
            $artcookies_extactive = Tools::getValue('ARTCOKIECHOICESPRO_EXTACTIVE');
            $artcookies_shadow = Tools::getValue('ARTCOKIECHOICESPRO_SHADOW');
            $artcookies_compress = Tools::getValue('ARTCOKIECHOICESPRO_COMPRESS');
            $artcookies_position = Tools::getValue('ARTCOKIECHOICESPRO_POSITION');
            $artcookies_disable = Tools::getValue('ARTCOKIECHOICESPRO_DISABLE');
            $artcookies_seo_protection = Tools::getValue('ARTCOKIECHOICESPRO_SEO_PROTECTION');
            $artcookies_seo_bots = $this->normalizeSeoBotList((string) Tools::getValue('ARTCOKIECHOICESPRO_SEO_BOTS'));
            $artcookies_auto_consent_version = (int) Tools::getValue('ARTCOKIECHOICESPRO_AUTO_CONSENT_VERSION');

            if (!in_array($artcookies_position, $this->bannerPositions(), true)) {
                $artcookies_position = 'bottom';
            }

            if ($artcookies_seo_bots === '') {
                $artcookies_seo_bots = $this->getDefaultSeoBotList();
            }

            foreach ($languages as $lang) {
                $artcookies_url[$lang['id_lang']] = pSQL(
                    Tools::getValue('ARTCOKIECHOICESPRO_PRIVACY_EXT_' . $lang['id_lang'])
                );
            }

            Configuration::updateValue('ARTCOKIECHOICESPRO_PRIVACY_EXT', $artcookies_url);
            Configuration::updateValue('ARTCOKIECHOICESPRO_EXTACTIVE', (int) $artcookies_extactive);
            foreach ($colours as $key => $colour) {
                Configuration::updateValue('ARTCOKIECHOICESPRO_' . $key . '_COLOR', $colour);
            }
            Configuration::updateValue('ARTCOKIECHOICESPRO_BODY_BANNER', $bodyBanner);
            Configuration::updateValue('ARTCOKIECHOICESPRO_BANNER_STYLE', $bannerStyle);
            Configuration::updateValue('ARTCOKIECHOICESPRO_POSITION', pSQL($artcookies_position));
            Configuration::updateValue('ARTCOKIECHOICESPRO_DISABLE', pSQL($artcookies_disable));
            Configuration::updateValue('ARTCOKIECHOICESPRO_SHADOW', (int) $artcookies_shadow);
            Configuration::updateValue('ARTCOKIECHOICESPRO_COMPRESS', (int) $artcookies_compress);
            Configuration::updateValue('ARTCOKIECHOICESPRO_SEO_PROTECTION', (int) $artcookies_seo_protection);
            Configuration::updateValue('ARTCOKIECHOICESPRO_SEO_BOTS', $artcookies_seo_bots);
            Configuration::updateValue('ARTCOKIECHOICESPRO_AUTO_CONSENT_VERSION', $artcookies_auto_consent_version ? 1 : 0);
            $this->incrementConsentVersionIfEnabled((bool) $artcookies_auto_consent_version);

            $advanced_setting = $this->renderAdvForm();
            $this->_clearCache('artcookiechoices.tpl');
            $outputadv .= $this->displayConfirmation($this->l('Advanced settings updated'));
        }

        if (Tools::isSubmit('submitConsentLog')) {
            $active_1 = '';
            $active_2 = '';
            $active_3 = 'active';
            $artcookies_consent_log = (int) Tools::getValue('ARTCOKIECHOICESPRO_CONSENT_LOG');
            $artcookies_consent_log_retention = (int) Tools::getValue('ARTCOKIECHOICESPRO_CONSENT_LOG_RETENTION');

            if (!in_array($artcookies_consent_log_retention, [6, 12, 24], true)) {
                $artcookies_consent_log_retention = 12;
            }

            Configuration::updateValue('ARTCOKIECHOICESPRO_CONSENT_LOG', $artcookies_consent_log ? 1 : 0);
            Configuration::updateValue('ARTCOKIECHOICESPRO_CONSENT_LOG_RETENTION', $artcookies_consent_log_retention);
            $this->cleanupConsentLog();
            $consent_log_setting = $this->renderConsentLogForm();
            $output_consent_log .= $this->displayConfirmation($this->l('Consent log settings updated'));
        }

        $bannerTexts = Tools::isSubmit('submitUpdate') ? $this->bannerTexts() : [];
        if ($bannerTexts === false) {
            $output .= $this->displayError($this->l('Check the banner text and button labels in every language.'));
        } elseif (Tools::isSubmit('submitUpdate') && !$this->validBasicConsentSettings()) {
            $output .= $this->displayError($this->l('Invalid tracking settings. Check the mode, GA4 ID and Analytics category.'));
        } elseif (Tools::isSubmit('submitUpdate')) {
            $active_1 = 'active';
            $active_2 = '';
            $active_3 = '';
            $artcookies_active = Tools::getValue('ARTCOKIECHOICESPRO_ACTIVE');
            $artcookies_consentmode = Tools::getValue('ARTCOKIECHOICESPRO_CONSENTMODE');
            $artcookies_cms = Tools::getValue('ARTCOKIECHOICESPRO_PRIVACY_CMS');
            $artcookies_target = Tools::getValue('ARTCOKIECHOICESPRO_TARGET');
            $artcookies_revoke = Tools::getValue('ARTCOKIECHOICESPRO_REVOKE');

            foreach ($bannerTexts as $name => $values) {
                Configuration::updateValue($name, $values);
            }
            Configuration::updateValue('ARTCOKIECHOICESPRO_ACTIVE', (int) $artcookies_active);
            Configuration::updateValue('ARTCOKIECHOICESPRO_CONSENTMODE', (int) $artcookies_consentmode);
            Configuration::updateValue('ARTCOKIECHOICESPRO_PRIVACY_CMS', (int) $artcookies_cms);
            Configuration::updateValue('ARTCOKIECHOICESPRO_REVOKE', (int) $artcookies_revoke);
            Configuration::updateValue('ARTCOKIECHOICESPRO_TARGET', $artcookies_target);
            $this->saveCookieCategoryStatus();
            $this->incrementConsentVersionIfEnabled();

            $basic_setting = $this->renderForm();
            $this->_clearCache('artcookiechoices.tpl');

            $output .= $this->displayConfirmation($this->l('Basic settings updated'));
        }

        $link = $this->context->link->getModuleLink(
            $this->name,
            'disallow',
            [
                'token' => md5(_COOKIE_KEY_ . $this->name),
            ],
            true
        );

        $this->context->smarty->assign([
            'link' => $link,
            'shop_base_url' => $shop_base_url,
            'module_dir' => $this->_path,
            'consent_export_url' => $this->context->link->getAdminLink('AdminArtCookieConsentExport'),
            'consent_export_token' => Tools::getAdminTokenLite('AdminArtCookieConsentExport'),
            'active_1' => $active_1,
            'active_2' => $active_2,
            'active_3' => $active_3,
            'active_5' => $active_5,
            'media_setting' => $mediaOutput . $this->renderMediaForm(),
            'active_4' => $active_4,
            'basic_setting' => $basic_setting . $output,
            'advanced_setting' => $advanced_setting . $outputadv,
            'acc_preview' => $this->previewSettings(),
            'consent_log_setting' => $consent_log_setting . $output_consent_log,
        ]);

        $this->context->smarty->assign('module_dir', $this->_path);

        return $this->display(__FILE__, 'views/templates/admin/configure.tpl');
    }

    /**
     * Create the form that will be displayed in the configuration of your module.
     */
    protected function renderForm()
    {
        $helper = new HelperForm();

        $helper->show_toolbar = false;
        $helper->table = $this->table;
        $helper->module = $this;
        $helper->default_form_language = $this->context->language->id;
        $helper->allow_employee_form_lang = Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG', 0);

        $helper->identifier = $this->identifier;
        $helper->submit_action = 'submitUpdate';
        $helper->currentIndex = $this->context->link->getAdminLink('AdminModules', false)
            . '&configure=' . $this->name . '&tab_module=' . $this->tab . '&module_name=' . $this->name;
        $helper->token = Tools::getAdminTokenLite('AdminModules');

        $helper->tpl_vars = [
            'fields_value' => $this->getConfigFormValues(), /* Add values for your inputs */
            'languages' => $this->context->controller->getLanguages(),
            'id_language' => $this->context->language->id,
        ];

        $form = $this->getConfigBasic();
        $basic_setting = $helper->generateForm([$form]);

        return $basic_setting;
    }

    protected function renderAdvForm()
    {
        $helper = new HelperForm();

        $helper->show_toolbar = false;
        $helper->table = $this->table;
        $helper->module = $this;
        $helper->default_form_language = $this->context->language->id;
        $helper->allow_employee_form_lang = Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG', 0);

        $helper->identifier = $this->identifier;
        $helper->submit_action = 'submitAdv';
        $helper->currentIndex = $this->context->link->getAdminLink('AdminModules', false)
            . '&configure=' . $this->name . '&tab_module=' . $this->tab . '&module_name=' . $this->name;
        $helper->token = Tools::getAdminTokenLite('AdminModules');

        $helper->tpl_vars = [
            'fields_value' => $this->getConfigAdvValues(), /* Add values for your inputs */
            'languages' => $this->context->controller->getLanguages(),
            'id_language' => $this->context->language->id,
        ];

        $form = $this->getConfigAdv();
        $form['form']['input'] = array_merge($this->trackingFields(), $form['form']['input']);
        $advanced_setting = $helper->generateForm([$form]);

        return $advanced_setting;
    }

    protected function renderConsentLogForm()
    {
        $helper = new HelperForm();

        $helper->show_toolbar = false;
        $helper->table = $this->table;
        $helper->module = $this;
        $helper->default_form_language = $this->context->language->id;
        $helper->allow_employee_form_lang = Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG', 0);
        $helper->identifier = $this->identifier;
        $helper->submit_action = 'submitConsentLog';
        $helper->currentIndex = $this->context->link->getAdminLink('AdminModules', false)
            . '&configure=' . $this->name . '&tab_module=' . $this->tab . '&module_name=' . $this->name;
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->tpl_vars = [
            'fields_value' => $this->getConfigConsentLogValues(),
            'languages' => $this->context->controller->getLanguages(),
            'id_language' => $this->context->language->id,
        ];

        return $helper->generateForm([$this->getConfigConsentLog()]);
    }

    /**
     * Create the structure of your basic form.
     */
    protected function getConfigAdv()
    {
        return [
            'form' => [
                'input' => [
                    [
                        'type' => 'select',
                        'label' => $this->l('Banner style'),
                        'name' => 'ARTCOKIECHOICESPRO_BANNER_STYLE',
                        'options' => [
                            'query' => [
                                ['id' => '1', 'name' => $this->l('Style 1 - Classic')],
                                ['id' => '2', 'name' => $this->l('Style 2 - Checkboxes')],
                                ['id' => '3', 'name' => $this->l('Style 3 - Switches')],
                                ['id' => '4', 'name' => $this->l('Style 4 - Compact')],
                                ['id' => '5', 'name' => $this->l('Style 5 - Accordion')],
                                ['id' => '6', 'name' => $this->l('Style 6 - Floating card')],
                            ],
                            'id' => 'id',
                            'name' => 'name',
                        ],
                        'desc' => $this->l('Colours, position and shadow apply to all styles. Accept and Reject use the same colours.'),
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->l('Custom theme compatibility (experimental)'),
                        'name' => 'ARTCOKIECHOICESPRO_BODY_BANNER',
                        'is_bool' => true,
                        'values' => [
                            ['id' => 'body_banner_on', 'value' => 1, 'label' => $this->l('Enabled')],
                            ['id' => 'body_banner_off', 'value' => 0, 'label' => $this->l('Disabled')],
                        ],
                        'desc' => $this->l('Enable only if your theme or page builder omits displayFooter. The banner will use displayBeforeBodyClosingTag.'),
                    ],
                    [
                        'type' => 'color',
                        'label' => $this->l('Background colour'),
                        'name' => Tools::strtoupper($this->name) . '_BANNER_COLOR',
                        'desc' => $this->l('Colour banner cookies background'),
                    ],
                    [
                        'type' => 'color',
                        'label' => $this->l('Text colour'),
                        'name' => Tools::strtoupper($this->name) . '_TEXT_COLOR',
                        'desc' => $this->l('Colour for the text in the Banner Cookies'),
                    ],
                    [
                        'type' => 'select',
                        'label' => $this->l('Banner Position'),
                        'name' => Tools::strtoupper($this->name) . '_POSITION',
                        'options' => [
                            'query' => [
                                ['id' => 'top', 'name' => $this->l('top')],
                                ['id' => 'bottom', 'name' => $this->l('bottom')],
                                ['id' => 'center', 'name' => $this->l('center')],
                                ['id' => 'bottom-left', 'name' => $this->l('Bottom left')],
                                ['id' => 'bottom-right', 'name' => $this->l('Bottom right')],
                            ],
                            'id' => 'id',
                            'name' => 'name',
                        ],
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->l('Add shadow'),
                        'name' => Tools::strtoupper($this->name) . '_SHADOW',
                        'is_bool' => true,
                        'desc' => $this->l('Add shadow to the banner'),
                        'values' => [
                            [
                                'id' => 'active_on',
                                'value' => 1,
                                'label' => $this->l('Enabled'),
                            ],
                            [
                                'id' => 'active_off',
                                'value' => 0,
                                'label' => $this->l('Disabled'),
                            ],
                        ],
                    ],
                    [
                        'type' => 'color',
                        'label' => $this->l('Shadow colour'),
                        'name' => Tools::strtoupper($this->name) . '_SHADOW_COLOR',
                        'desc' => $this->l('Colour for the shadow in the Banner Cookies'),
                    ],
                    [
                        'type' => 'color',
                        'label' => $this->l('Button colour'),
                        'name' => Tools::strtoupper($this->name) . '_BUTTON_COLOR',
                        'desc' => $this->l('Colour for the button in the Banner Cookies'),
                    ],
                    [
                        'type' => 'color',
                        'label' => $this->l('Button text colour'),
                        'name' => Tools::strtoupper($this->name) . '_BTEXT_COLOR',
                        'desc' => $this->l('Colour for the text in button'),
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->l('External link'),
                        'name' => Tools::strtoupper($this->name) . '_EXTACTIVE',
                        'is_bool' => true,
                        'desc' => $this->l('Use external link for privacy information (disabled use CMS)'),
                        'values' => [
                            [
                                'id' => 'active_on',
                                'value' => 1,
                                'label' => $this->l('Enabled'),
                            ],
                            [
                                'id' => 'active_off',
                                'value' => 0,
                                'label' => $this->l('Disabled'),
                            ],
                        ],
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->l('Alternative Privacy URL'),
                        'name' => Tools::strtoupper($this->name) . '_PRIVACY_EXT',
                        'lang' => true,
                        'autoload_rte' => true,
                        'desc' => $this->l('Link to external privacy information'),
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->l('Current consent version'),
                        'name' => Tools::strtoupper($this->name) . '_CONSENT_VERSION',
                        'class' => 'fixed-width-sm',
                        'disabled' => true,
                        'desc' => $this->l('This value is used to request consent again after relevant configuration changes.'),
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->l('Automatic consent version counter'),
                        'name' => Tools::strtoupper($this->name) . '_AUTO_CONSENT_VERSION',
                        'is_bool' => true,
                        'desc' => $this->l('Increase the consent version automatically when module settings are saved.'),
                        'values' => [
                            [
                                'id' => 'auto_consent_version_on',
                                'value' => 1,
                                'label' => $this->l('Enabled'),
                            ],
                            [
                                'id' => 'auto_consent_version_off',
                                'value' => 0,
                                'label' => $this->l('Disabled'),
                            ],
                        ],
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->l('SEO protection'),
                        'name' => Tools::strtoupper($this->name) . '_SEO_PROTECTION',
                        'is_bool' => true,
                        'desc' => $this->l('Hide the cookie banner and preference links from known search engine crawlers.'),
                        'values' => [
                            [
                                'id' => 'active_on',
                                'value' => 1,
                                'label' => $this->l('Enabled'),
                            ],
                            [
                                'id' => 'active_off',
                                'value' => 0,
                                'label' => $this->l('Disabled'),
                            ],
                        ],
                    ],
                    [
                        'type' => 'textarea',
                        'label' => $this->l('Crawler user agents'),
                        'name' => Tools::strtoupper($this->name) . '_SEO_BOTS',
                        'cols' => 60,
                        'rows' => 8,
                        'desc' => $this->l('One crawler signature per line. Comma-separated lists are also accepted. Matching is case-insensitive.'),
                    ],
                ],
                'submit' => [
                    'title' => $this->l('Save'),
                    'name' => 'submitAdv',
                ],
            ],
        ];
    }

    protected function getConfigAdvValues()
    {
        $languages = Language::getLanguages(false);

        $artcookies_url = [];
        foreach ($languages as $language) {
            $artcookies_url[$language['id_lang']] = pSQL(
                Configuration::get('ARTCOKIECHOICESPRO_PRIVACY_EXT', $language['id_lang'])
            );
        }

        $tracking = [];
        foreach ($this->trackingSettings() as $key => $value) {
            $tracking['ARTCOKIECHOICESPRO_' . $key] = $value;
        }

        // Legacy shops can have empty colours. Show the same defaults as the live banner.
        $colours = [];
        foreach ($this->bannerColours() as $key => $colour) {
            $name = 'ARTCOKIECHOICESPRO_' . $key . '_COLOR';
            $value = Tools::getValue($name);
            $colours[$name] = $this->isBannerColour($value) ? $value : $colour;
        }

        return $tracking + $colours + [
            'ARTCOKIECHOICESPRO_BODY_BANNER' => (int) $this->useBodyBanner(),
            'ARTCOKIECHOICESPRO_BANNER_STYLE' => $this->bannerStyle(),
            'ARTCOKIECHOICESPRO_EXTACTIVE' => Tools::getValue('ARTCOKIECHOICESPRO_EXTACTIVE', Configuration::get('ARTCOKIECHOICESPRO_EXTACTIVE')),
            'ARTCOKIECHOICESPRO_SHADOW' => Tools::getValue('ARTCOKIECHOICESPRO_SHADOW', Configuration::get('ARTCOKIECHOICESPRO_SHADOW')),
            'ARTCOKIECHOICESPRO_COMPRESS' => Tools::getValue('ARTCOKIECHOICESPRO_COMPRESS', Configuration::get('ARTCOKIECHOICESPRO_COMPRESS')),
            'ARTCOKIECHOICESPRO_POSITION' => Tools::getValue('ARTCOKIECHOICESPRO_POSITION', Configuration::get('ARTCOKIECHOICESPRO_POSITION')),
            'ARTCOKIECHOICESPRO_DISABLE' => Tools::getValue('ARTCOKIECHOICESPRO_DISABLE', Configuration::get('ARTCOKIECHOICESPRO_DISABLE')),
            'ARTCOKIECHOICESPRO_PRIVACY_EXT' => Tools::getValue('ARTCOKIECHOICESPRO_PRIVACY_EXT', $artcookies_url),
            'ARTCOKIECHOICESPRO_CONSENT_VERSION' => Tools::getValue('ARTCOKIECHOICESPRO_CONSENT_VERSION', $this->getConsentVersion()),
            'ARTCOKIECHOICESPRO_AUTO_CONSENT_VERSION' => Tools::getValue('ARTCOKIECHOICESPRO_AUTO_CONSENT_VERSION', Configuration::get('ARTCOKIECHOICESPRO_AUTO_CONSENT_VERSION')),
            'ARTCOKIECHOICESPRO_SEO_PROTECTION' => Tools::getValue('ARTCOKIECHOICESPRO_SEO_PROTECTION', Configuration::get('ARTCOKIECHOICESPRO_SEO_PROTECTION')),
            'ARTCOKIECHOICESPRO_SEO_BOTS' => Tools::getValue(
                'ARTCOKIECHOICESPRO_SEO_BOTS',
                $this->normalizeSeoBotList((string) Configuration::get('ARTCOKIECHOICESPRO_SEO_BOTS'))
            ),
        ];
    }

    protected function getConfigConsentLog()
    {
        return [
            'form' => [
                'legend' => [
                    'title' => $this->l('Consent log settings'),
                    'icon' => 'icon-lock',
                ],
                'input' => [
                    [
                        'type' => 'switch',
                        'label' => $this->l('Enable consent log'),
                        'name' => Tools::strtoupper($this->name) . '_CONSENT_LOG',
                        'is_bool' => true,
                        'desc' => $this->l('Store a lightweight server-side consent record with anonymized IP and hashed technical identifiers.'),
                        'values' => [
                            [
                                'id' => 'consent_log_on',
                                'value' => 1,
                                'label' => $this->l('Enabled'),
                            ],
                            [
                                'id' => 'consent_log_off',
                                'value' => 0,
                                'label' => $this->l('Disabled'),
                            ],
                        ],
                    ],
                    [
                        'type' => 'select',
                        'label' => $this->l('Consent log retention'),
                        'name' => Tools::strtoupper($this->name) . '_CONSENT_LOG_RETENTION',
                        'desc' => $this->l('Automatically delete consent log entries older than the selected retention period.'),
                        'options' => [
                            'query' => [
                                ['id' => '6', 'name' => $this->l('6 months')],
                                ['id' => '12', 'name' => $this->l('12 months')],
                                ['id' => '24', 'name' => $this->l('24 months')],
                            ],
                            'id' => 'id',
                            'name' => 'name',
                        ],
                    ],
                ],
                'submit' => [
                    'title' => $this->l('Save'),
                    'name' => 'submitConsentLog',
                ],
            ],
        ];
    }

    protected function getConfigConsentLogValues()
    {
        return [
            'ARTCOKIECHOICESPRO_CONSENT_LOG' => Tools::getValue('ARTCOKIECHOICESPRO_CONSENT_LOG', Configuration::get('ARTCOKIECHOICESPRO_CONSENT_LOG')),
            'ARTCOKIECHOICESPRO_CONSENT_LOG_RETENTION' => Tools::getValue('ARTCOKIECHOICESPRO_CONSENT_LOG_RETENTION', $this->getConsentLogRetention()),
        ];
    }

    /**
     * Create the structure of your basic form.
     */
    protected function getConfigBasic()
    {
        $cms_options = $this->getCmsLinks();

        return [
            'form' => [
                'input' => [
                    [
                        'type' => 'switch',
                        'label' => $this->l('Activate Cookies Banner'),
                        'name' => Tools::strtoupper($this->name) . '_ACTIVE',
                        'is_bool' => true,
                        'desc' => $this->l('Activate the Banner Cookiechoices (EU Cookie Law)'),
                        'values' => [
                            [
                                'id' => 'active_on',
                                'value' => 1,
                                'label' => $this->l('Enabled'),
                            ],
                            [
                                'id' => 'active_off',
                                'value' => 0,
                                'label' => $this->l('Disabled'),
                            ],
                        ],
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->l('Activate Consent Mode'),
                        'name' => Tools::strtoupper($this->name) . '_CONSENTMODE',
                        'is_bool' => true,
                        'desc' => $this->l('Enable Google and Microsoft Consent Mode'),
                        'values' => [
                            [
                                'id' => 'consent_mode_on',
                                'value' => 1,
                                'label' => $this->l('Enabled'),
                            ],
                            [
                                'id' => 'consent_mode_off',
                                'value' => 0,
                                'label' => $this->l('Disabled'),
                            ],
                        ],
                    ],
                    [
                        'type' => 'textarea',
                        'label' => $this->l('Banner Notice Text'),
                        'name' => Tools::strtoupper($this->name) . '_TEXT',
                        'lang' => true,
                        'autoload_rte' => true,
                        'desc' => $this->l('Text to show in the cookies banner'),
                        'class' => 'artcookie-banner-textarea',
                        'cols' => 60,
                        'rows' => 20,
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->l('Privacy Link Text'),
                        'name' => Tools::strtoupper($this->name) . '_LINKTXT',
                        'lang' => true,
                        'autoload_rte' => true,
                        'desc' => $this->l('Text to privacy link'),
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->l('Buttom Reject Text'),
                        'name' => Tools::strtoupper($this->name) . '_REJECT',
                        'lang' => true,
                        'autoload_rte' => true,
                        'desc' => $this->l('Text buttom'),
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->l('Buttom Accept Text'),
                        'name' => Tools::strtoupper($this->name) . '_BUTTUMTXT',
                        'lang' => true,
                        'autoload_rte' => true,
                        'desc' => $this->l('Text buttom'),
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->l('Customize Button Text'),
                        'name' => Tools::strtoupper($this->name) . '_CUSTOMIZE',
                        'lang' => true,
                        'desc' => $this->l('Text for the button that opens cookie preferences'),
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->l('Save Preferences Button Text'),
                        'name' => Tools::strtoupper($this->name) . '_SAVE_PREFS',
                        'lang' => true,
                        'desc' => $this->l('Text for the button that saves selected cookie categories'),
                    ],
                    [
                        'type' => 'select',
                        'label' => $this->l('Select Privacy URL'),
                        'name' => Tools::strtoupper($this->name) . '_PRIVACY_CMS',
                        'desc' => $this->l('Select CMS of your cookies text'),
                        'options' => [
                            'query' => $cms_options,
                            'id' => 'id',
                            'name' => 'name',
                        ],
                    ],
                    [
                        'type' => 'select',
                        'label' => $this->l('Link target atribute'),
                        'name' => Tools::strtoupper($this->name) . '_TARGET',
                        'desc' => $this->l('The target attribute specifies where to open the linked document'),
                        'options' => [
                            'query' => [
                                ['id' => '_self', 'name' => $this->l('_self: opens the linked document in the same frame as it was clicked (this is default)')],
                                ['id' => '_blank', 'name' => $this->l('_blank: opens the linked document in a new window or tab')],
                                ['id' => '_parent', 'name' => $this->l('_parent: opens the linked document in the parent frame')],
                                ['id' => '_top', 'name' => $this->l('_top: opens the linked document in the full body of the window')],
                            ],
                            'id' => 'id',
                            'name' => 'name',
                        ],
                    ],
                    [
                        'type' => 'select',
                        'label' => $this->l('Unsubscribe link'),
                        'name' => Tools::strtoupper($this->name) . '_REVOKE',
                        'desc' => $this->l('Position of the link for cancel the consent'),
                        'options' => [
                            'query' => [
                                ['id' => '0', 'name' => $this->l('Select')],
                                ['id' => '1', 'name' => $this->l('displayFooterBefore')],
                                ['id' => '2', 'name' => $this->l('displayFooter')],
                                ['id' => '3', 'name' => $this->l('displayFooterAfter')],
                                ['id' => '4', 'name' => $this->l('CookiesDisable')],
                            ],
                            'id' => 'id',
                            'name' => 'name',
                        ],
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->l('Functional cookies category'),
                        'name' => Tools::strtoupper($this->name) . '_CAT_FUNCTIONAL_ACTIVE',
                        'is_bool' => true,
                        'desc' => $this->l('Allow customers to manage functional cookie consent'),
                        'values' => [
                            [
                                'id' => 'functional_on',
                                'value' => 1,
                                'label' => $this->l('Enabled'),
                            ],
                            [
                                'id' => 'functional_off',
                                'value' => 0,
                                'label' => $this->l('Disabled'),
                            ],
                        ],
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->l('Analytics cookies category'),
                        'name' => Tools::strtoupper($this->name) . '_CAT_ANALYTICS_ACTIVE',
                        'is_bool' => true,
                        'desc' => $this->l('Allow customers to manage analytics cookie consent'),
                        'values' => [
                            [
                                'id' => 'analytics_on',
                                'value' => 1,
                                'label' => $this->l('Enabled'),
                            ],
                            [
                                'id' => 'analytics_off',
                                'value' => 0,
                                'label' => $this->l('Disabled'),
                            ],
                        ],
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->l('Performance cookies category'),
                        'name' => Tools::strtoupper($this->name) . '_CAT_PERFORMANCE_ACTIVE',
                        'is_bool' => true,
                        'desc' => $this->l('Allow customers to manage performance cookie consent'),
                        'values' => [
                            [
                                'id' => 'performance_on',
                                'value' => 1,
                                'label' => $this->l('Enabled'),
                            ],
                            [
                                'id' => 'performance_off',
                                'value' => 0,
                                'label' => $this->l('Disabled'),
                            ],
                        ],
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->l('Advertising cookies category'),
                        'name' => Tools::strtoupper($this->name) . '_CAT_MARKETING_ACTIVE',
                        'is_bool' => true,
                        'desc' => $this->l('Allow customers to manage advertising cookie consent'),
                        'values' => [
                            [
                                'id' => 'marketing_on',
                                'value' => 1,
                                'label' => $this->l('Enabled'),
                            ],
                            [
                                'id' => 'marketing_off',
                                'value' => 0,
                                'label' => $this->l('Disabled'),
                            ],
                        ],
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->l('Other cookies category'),
                        'name' => Tools::strtoupper($this->name) . '_CAT_OTHER_ACTIVE',
                        'is_bool' => true,
                        'desc' => $this->l('Allow customers to manage uncategorized or custom cookie consent'),
                        'values' => [
                            [
                                'id' => 'other_on',
                                'value' => 1,
                                'label' => $this->l('Enabled'),
                            ],
                            [
                                'id' => 'other_off',
                                'value' => 0,
                                'label' => $this->l('Disabled'),
                            ],
                        ],
                    ],
                ],
                'submit' => [
                    'title' => $this->l('Save'),
                    'name' => 'submitUpdate',
                ],
            ],
        ];
    }

    /**
     * Set values for the inputs.
     */
    protected function getConfigFormValues()
    {
        $languages = Language::getLanguages(false);
        $artcookies_text = [];
        $artcookies_linktxt = [];
        $artcookies_buttomtxt = [];
        $artcookies_reject = [];
        $artcookies_customize = [];
        $artcookies_save_preferences = [];

        foreach ($languages as $language) {
            $artcookies_text[$language['id_lang']] = Configuration::get('ARTCOKIECHOICESPRO_TEXT', $language['id_lang']);
            $artcookies_linktxt[$language['id_lang']] = Configuration::get('ARTCOKIECHOICESPRO_LINKTXT', $language['id_lang']);
            $artcookies_buttomtxt[$language['id_lang']] = Configuration::get('ARTCOKIECHOICESPRO_BUTTUMTXT', $language['id_lang']);
            $artcookies_reject[$language['id_lang']] = Configuration::get('ARTCOKIECHOICESPRO_REJECT', $language['id_lang']);
            $artcookies_customize[$language['id_lang']] = Configuration::get('ARTCOKIECHOICESPRO_CUSTOMIZE', $language['id_lang']);
            $artcookies_save_preferences[$language['id_lang']] = Configuration::get('ARTCOKIECHOICESPRO_SAVE_PREFS', $language['id_lang']);
        }

        return [
            'ARTCOKIECHOICESPRO_ACTIVE' => Tools::getValue('ARTCOKIECHOICESPRO_ACTIVE', Configuration::get('ARTCOKIECHOICESPRO_ACTIVE')),
            'ARTCOKIECHOICESPRO_CONSENTMODE' => Tools::getValue('ARTCOKIECHOICESPRO_CONSENTMODE', Configuration::get('ARTCOKIECHOICESPRO_CONSENTMODE')),
            'ARTCOKIECHOICESPRO_PRIVACY_CMS' => Tools::getValue('ARTCOKIECHOICESPRO_PRIVACY_CMS', Configuration::get('ARTCOKIECHOICESPRO_PRIVACY_CMS')),
            'ARTCOKIECHOICESPRO_TARGET' => Tools::getValue('ARTCOKIECHOICESPRO_TARGET', Configuration::get('ARTCOKIECHOICESPRO_TARGET')),
            'ARTCOKIECHOICESPRO_REVOKE' => Tools::getValue('ARTCOKIECHOICESPRO_REVOKE', Configuration::get('ARTCOKIECHOICESPRO_REVOKE')),
            'ARTCOKIECHOICESPRO_TEXT' => Tools::getValue('ARTCOKIECHOICESPRO_TEXT', $artcookies_text),
            'ARTCOKIECHOICESPRO_LINKTXT' => Tools::getValue('ARTCOKIECHOICESPRO_LINKTXT', $artcookies_linktxt),
            'ARTCOKIECHOICESPRO_BUTTUMTXT' => Tools::getValue('ARTCOKIECHOICESPRO_BUTTUMTXT', $artcookies_buttomtxt),
            'ARTCOKIECHOICESPRO_REJECT' => Tools::getValue('ARTCOKIECHOICESPRO_REJECT', $artcookies_reject),
            'ARTCOKIECHOICESPRO_CUSTOMIZE' => Tools::getValue('ARTCOKIECHOICESPRO_CUSTOMIZE', $artcookies_customize),
            'ARTCOKIECHOICESPRO_SAVE_PREFS' => Tools::getValue('ARTCOKIECHOICESPRO_SAVE_PREFS', $artcookies_save_preferences),
            'ARTCOKIECHOICESPRO_CAT_FUNCTIONAL_ACTIVE' => Tools::getValue('ARTCOKIECHOICESPRO_CAT_FUNCTIONAL_ACTIVE', $this->getCookieCategoryActiveValue('functional')),
            'ARTCOKIECHOICESPRO_CAT_ANALYTICS_ACTIVE' => Tools::getValue('ARTCOKIECHOICESPRO_CAT_ANALYTICS_ACTIVE', $this->getCookieCategoryActiveValue('analytics')),
            'ARTCOKIECHOICESPRO_CAT_PERFORMANCE_ACTIVE' => Tools::getValue('ARTCOKIECHOICESPRO_CAT_PERFORMANCE_ACTIVE', $this->getCookieCategoryActiveValue('performance')),
            'ARTCOKIECHOICESPRO_CAT_MARKETING_ACTIVE' => Tools::getValue('ARTCOKIECHOICESPRO_CAT_MARKETING_ACTIVE', $this->getCookieCategoryActiveValue('marketing')),
            'ARTCOKIECHOICESPRO_CAT_OTHER_ACTIVE' => Tools::getValue('ARTCOKIECHOICESPRO_CAT_OTHER_ACTIVE', $this->getCookieCategoryActiveValue('other')),
        ];
    }

    public function getCookieCategoryKeys()
    {
        return [
            'functional',
            'analytics',
            'performance',
            'marketing',
            'other',
        ];
    }

    public function getDefaultCookieCategoryTexts()
    {
        return [
            'necessary' => [
                'label' => 'Necessary cookies',
                'description' => 'Required for the shop to work and cannot be disabled.',
            ],
            'functional' => [
                'label' => 'Functional cookies',
                'description' => 'Help us provide enhanced features and remember your choices.',
            ],
            'analytics' => [
                'label' => 'Analytics cookies',
                'description' => 'Help us understand how customers use the shop.',
            ],
            'performance' => [
                'label' => 'Performance cookies',
                'description' => 'Help us measure and improve site performance.',
            ],
            'marketing' => [
                'label' => 'Advertising cookies',
                'description' => 'Allow personalized advertising and campaign measurement.',
            ],
            'other' => [
                'label' => 'Other cookies',
                'description' => 'Cover additional optional cookies not included in the other categories.',
            ],
        ];
    }

    public function getDefaultPrivacyNoticeTexts()
    {
        return [
            'en' => 'We use cookies and similar technologies to make this website work, improve your experience, measure traffic, and personalize content or ads. Some cookies are necessary and are always active; optional cookies are used only with your consent. You can accept all cookies, reject optional cookies, or customize your preferences at any time. For more information, please read our cookie policy.',
            'it' => 'Utilizziamo cookie e tecnologie simili per far funzionare questo sito, migliorare la tua esperienza, misurare il traffico e personalizzare contenuti o annunci. Alcuni cookie sono necessari e sono sempre attivi; i cookie opzionali vengono utilizzati solo con il tuo consenso. Puoi accettare tutti i cookie, rifiutare quelli opzionali o personalizzare le preferenze in qualsiasi momento. Per maggiori informazioni, leggi la nostra cookie policy.',
            'es' => 'Utilizamos cookies y tecnologías similares para que este sitio funcione, mejorar tu experiencia, medir el tráfico y personalizar contenidos o anuncios. Algunas cookies son necesarias y están siempre activas; las cookies opcionales se utilizan solo con tu consentimiento. Puedes aceptar todas las cookies, rechazar las opcionales o personalizar tus preferencias en cualquier momento. Para más información, lee nuestra política de cookies.',
            'fr' => 'Nous utilisons des cookies et des technologies similaires pour faire fonctionner ce site, améliorer votre expérience, mesurer le trafic et personnaliser les contenus ou les publicités. Certains cookies sont nécessaires et restent toujours actifs; les cookies optionnels ne sont utilisés qu’avec votre consentement. Vous pouvez accepter tous les cookies, refuser les cookies optionnels ou personnaliser vos préférences à tout moment. Pour en savoir plus, consultez notre politique relative aux cookies.',
            'pl' => 'Używamy plików cookie i podobnych technologii, aby zapewnić działanie sklepu, poprawiać komfort korzystania z niego, mierzyć ruch oraz personalizować treści i reklamy. Niezbędne pliki cookie są zawsze aktywne. Opcjonalnych używamy wyłącznie za Twoją zgodą. Możesz zaakceptować wszystkie pliki cookie, odrzucić opcjonalne lub w dowolnej chwili zmienić preferencje. Więcej informacji znajdziesz w polityce plików cookie.',
            'de' => 'Wir verwenden Cookies und ähnliche Technologien, damit diese Website funktioniert, um Ihre Erfahrung zu verbessern, den Datenverkehr zu messen und Inhalte oder Anzeigen zu personalisieren. Einige Cookies sind erforderlich und immer aktiv; optionale Cookies werden nur mit Ihrer Zustimmung verwendet. Sie können alle Cookies akzeptieren, optionale Cookies ablehnen oder Ihre Einstellungen jederzeit anpassen. Weitere Informationen finden Sie in unserer Cookie-Richtlinie.',
        ];
    }

    public function getDefaultInterfaceTexts()
    {
        return [
            'en' => [
                'privacy_link' => 'Read the cookie policy',
                'reject' => 'Reject all',
                'accept' => 'Accept all',
                'customize' => 'Customize',
                'save_preferences' => 'Save preferences',
            ],
            'it' => [
                'privacy_link' => 'Leggi la cookie policy',
                'reject' => 'Rifiuta tutto',
                'accept' => 'Accetta tutto',
                'customize' => 'Personalizza',
                'save_preferences' => 'Salva preferenze',
            ],
            'es' => [
                'privacy_link' => 'Leer la política de cookies',
                'reject' => 'Rechazar todo',
                'accept' => 'Aceptar todo',
                'customize' => 'Personalizar',
                'save_preferences' => 'Guardar preferencias',
            ],
            'fr' => [
                'privacy_link' => 'Lire la politique relative aux cookies',
                'reject' => 'Tout refuser',
                'accept' => 'Tout accepter',
                'customize' => 'Personnaliser',
                'save_preferences' => 'Enregistrer les préférences',
            ],
            'pl' => [
                'privacy_link' => 'Przeczytaj politykę plików cookie',
                'reject' => 'Odrzuć wszystko',
                'accept' => 'Akceptuj wszystko',
                'customize' => 'Dostosuj',
                'save_preferences' => 'Zapisz preferencje',
            ],
            'de' => [
                'privacy_link' => 'Cookie-Richtlinie lesen',
                'reject' => 'Alle ablehnen',
                'accept' => 'Alle akzeptieren',
                'customize' => 'Anpassen',
                'save_preferences' => 'Einstellungen speichern',
            ],
        ];
    }

    public function installCookieCategoryConfiguration($category_labels = [], $category_descriptions = [])
    {
        $result = true;
        $category_defaults = $this->getDefaultCookieCategoryTexts();
        $category_keys = array_merge(['necessary'], $this->getCookieCategoryKeys());

        foreach ($category_keys as $category_key) {
            $config_key = Tools::strtoupper($category_key);
            $labels = isset($category_labels[$category_key]) ? $category_labels[$category_key] : [];
            $descriptions = isset($category_descriptions[$category_key]) ? $category_descriptions[$category_key] : [];

            if (empty($labels)) {
                $labels = $this->buildLocalizedDefaultValue($category_defaults[$category_key]['label']);
            }

            if (empty($descriptions)) {
                $descriptions = $this->buildLocalizedDefaultValue($category_defaults[$category_key]['description']);
            }

            if ($category_key !== 'necessary') {
                $result = $result && Configuration::updateValue(
                    Tools::strtoupper($this->name) . '_CAT_' . $config_key . '_ACTIVE',
                    '1'
                );
            }

            $result = $result && Configuration::updateValue(
                Tools::strtoupper($this->name) . '_CAT_' . $config_key . '_LABEL',
                $labels
            );
            $result = $result && Configuration::updateValue(
                Tools::strtoupper($this->name) . '_CAT_' . $config_key . '_DESC',
                $descriptions
            );
        }

        return $result;
    }

    public function deleteCookieCategoryConfiguration()
    {
        $category_keys = array_merge(['necessary'], $this->getCookieCategoryKeys());

        foreach ($category_keys as $category_key) {
            $config_key = Tools::strtoupper($category_key);
            Configuration::deleteByName(Tools::strtoupper($this->name) . '_CAT_' . $config_key . '_ACTIVE');
            Configuration::deleteByName(Tools::strtoupper($this->name) . '_CAT_' . $config_key . '_LABEL');
            Configuration::deleteByName(Tools::strtoupper($this->name) . '_CAT_' . $config_key . '_DESC');
        }
    }

    protected function saveCookieCategoryStatus()
    {
        foreach ($this->getCookieCategoryKeys() as $category_key) {
            $config_key = 'ARTCOKIECHOICESPRO_CAT_' . Tools::strtoupper($category_key) . '_ACTIVE';
            Configuration::updateValue($config_key, (int) Tools::getValue($config_key));
        }
    }

    protected function getCookieCategoryActiveValue($category_key)
    {
        $value = Configuration::get('ARTCOKIECHOICESPRO_CAT_' . Tools::strtoupper($category_key) . '_ACTIVE');

        if ($value === false) {
            return 1;
        }

        return (int) $value;
    }

    public function installConsentLogTable()
    {
        $sql = 'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'artcookie_consent_log` (
            `id_artcookie_consent_log` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `id_shop` INT UNSIGNED NOT NULL DEFAULT 0,
            `id_guest` INT UNSIGNED NOT NULL DEFAULT 0,
            `id_customer` INT UNSIGNED NOT NULL DEFAULT 0,
            `consent_hash` CHAR(64) NOT NULL,
            `consent_version` VARCHAR(32) NOT NULL,
            `preferences_json` TEXT NOT NULL,
            `action` VARCHAR(32) NOT NULL,
            `ip_anonymized` VARCHAR(45) NOT NULL DEFAULT \'\',
            `ip_hash` CHAR(64) NOT NULL,
            `user_agent_hash` CHAR(64) NOT NULL,
            `date_add` DATETIME NOT NULL,
            PRIMARY KEY (`id_artcookie_consent_log`),
            KEY `idx_artcookie_consent_identity` (`id_shop`, `id_guest`, `id_customer`, `ip_hash`, `user_agent_hash`),
            KEY `idx_artcookie_consent_hash` (`consent_hash`),
            KEY `idx_artcookie_consent_date` (`date_add`)
        ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8;';

        return (bool) Db::getInstance()->execute($sql)
            && $this->installConsentLogGuestColumn();
    }

    public function installConsentLogGuestColumn()
    {
        $table = _DB_PREFIX_ . 'artcookie_consent_log';
        $column = Db::getInstance()->executeS(
            'SHOW COLUMNS FROM `' . pSQL($table) . '` LIKE \'id_guest\''
        );

        if (is_array($column) && !empty($column)) {
            return true;
        }

        $result = (bool) Db::getInstance()->execute(
            'ALTER TABLE `' . pSQL($table) . '`
            ADD `id_guest` INT UNSIGNED NOT NULL DEFAULT 0 AFTER `id_shop`,
            ADD KEY `idx_artcookie_consent_guest` (`id_shop`, `id_guest`)'
        );

        return $result;
    }

    protected function deleteConsentLogTable()
    {
        return (bool) Db::getInstance()->execute('DROP TABLE IF EXISTS `' . _DB_PREFIX_ . 'artcookie_consent_log`');
    }

    public function installConsentExportTab()
    {
        if ($this->getConsentExportTabId() > 0) {
            return true;
        }

        $tab = new Tab();
        $tab->active = false;
        $tab->class_name = 'AdminArtCookieConsentExport';
        $tab->module = $this->name;
        $tab->id_parent = -1;

        foreach (Language::getLanguages(false) as $language) {
            $tab->name[(int) $language['id_lang']] = 'Art Cookie Consent Export';
        }

        return (bool) $tab->add();
    }

    public function uninstallConsentExportTab()
    {
        $id_tab = $this->getConsentExportTabId();

        if ($id_tab <= 0) {
            return true;
        }

        $tab = new Tab($id_tab);

        return (bool) $tab->delete();
    }

    protected function getConsentExportTabId()
    {
        return (int) Db::getInstance()->getValue(
            'SELECT `id_tab`
            FROM `' . _DB_PREFIX_ . 'tab`
            WHERE `class_name` = \'' . pSQL('AdminArtCookieConsentExport') . '\''
        );
    }

    public function isConsentLogEnabled()
    {
        return (int) Configuration::get('ARTCOKIECHOICESPRO_CONSENT_LOG') === 1;
    }

    public function getConsentLogRetention()
    {
        $retention = (int) Configuration::get('ARTCOKIECHOICESPRO_CONSENT_LOG_RETENTION');

        if (!in_array($retention, [6, 12, 24], true)) {
            return 12;
        }

        return $retention;
    }

    public function getConsentLogToken()
    {
        return hash('sha256', _COOKIE_KEY_ . $this->name . '|consentlog');
    }

    protected function incrementConsentVersionIfEnabled($enabled = null)
    {
        if ($enabled === null) {
            $enabled = (int) Configuration::get('ARTCOKIECHOICESPRO_AUTO_CONSENT_VERSION') === 1;
        }

        if (!$enabled) {
            return true;
        }

        $current_version = $this->getConsentVersion();
        $next_version = ctype_digit($current_version) ? (string) ((int) $current_version + 1) : '1';

        return (bool) Configuration::updateValue('ARTCOKIECHOICESPRO_CONSENT_VERSION', $next_version);
    }

    public function anonymizeIpAddress($ip_address)
    {
        $ip_address = trim((string) $ip_address);

        if (filter_var($ip_address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $parts = explode('.', $ip_address);
            $parts[3] = '0';

            return implode('.', $parts);
        }

        if (filter_var($ip_address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            $packed = @inet_pton($ip_address);

            if ($packed === false) {
                return '';
            }

            return inet_ntop(substr($packed, 0, 8) . str_repeat("\0", 8));
        }

        return '';
    }

    public function cleanupConsentLog()
    {
        $retention = $this->getConsentLogRetention();
        $threshold = date('Y-m-d H:i:s', strtotime('-' . $retention . ' months'));

        return (bool) Db::getInstance()->delete(
            'artcookie_consent_log',
            'date_add < \'' . pSQL($threshold) . '\''
        );
    }

    public function getConsentVersion()
    {
        $version = (string) Configuration::get('ARTCOKIECHOICESPRO_CONSENT_VERSION');

        if (!$this->isValidConsentVersion($version)) {
            return '1';
        }

        return $version;
    }

    protected function isValidConsentVersion($version)
    {
        return is_string($version)
            && $version !== ''
            && Tools::strlen($version) <= 32
            && preg_match('/^[A-Za-z0-9._-]+$/', $version) === 1;
    }

    protected function buildLocalizedDefaultValue($value)
    {
        $localized_value = [];
        $languages = Language::getLanguages(false);

        foreach ($languages as $lang) {
            $localized_value[$lang['id_lang']] = pSQL($value);
        }

        return $localized_value;
    }

    protected function getLocalizedConfigurationValue($name, $id_lang, $fallback)
    {
        $value = Configuration::get($name, $id_lang);

        if ($value === false || $value === '') {
            return $fallback;
        }

        return $value;
    }

    protected function getDefaultSeoBotList()
    {
        return implode("\n", [
            'Googlebot',
            'Google-InspectionTool',
            'AdsBot-Google',
            'Mediapartners-Google',
            'bingbot',
            'BingPreview',
            'AdIdxBot',
            'MicrosoftPreview',
            'DuckDuckBot',
            'YandexBot',
            'Applebot',
            'facebookexternalhit',
            'facebot',
            'Twitterbot',
            'LinkedInBot',
            'Pinterestbot',
        ]);
    }

    protected function normalizeSeoBotList($bot_list)
    {
        return implode("\n", $this->parseSeoBotList($bot_list));
    }

    protected function parseSeoBotList($bot_list)
    {
        $normalized_bot_list = str_replace(['\\r\\n', '\\n', '\\r'], "\n", (string) $bot_list);
        $items = preg_split('/[\r\n,]+/', $normalized_bot_list);
        $bots = [];
        $seen = [];

        if (!is_array($items)) {
            return [];
        }

        foreach ($items as $item) {
            $bot = trim(strip_tags((string) $item));
            $bot = preg_replace('/[[:cntrl:]]+/', '', $bot);

            if (!is_string($bot)) {
                continue;
            }

            $bot = trim($bot);

            if ($bot === '' || Tools::strlen($bot) < 3) {
                continue;
            }

            $bot = Tools::substr($bot, 0, 80);
            $key = Tools::strtolower($bot);

            if (isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $bots[] = $bot;
        }

        return $bots;
    }

    protected function isSeoBotRequest()
    {
        if (!(bool) Configuration::get('ARTCOKIECHOICESPRO_SEO_PROTECTION')) {
            return false;
        }

        if (!isset($_SERVER['HTTP_USER_AGENT']) || trim((string) $_SERVER['HTTP_USER_AGENT']) === '') {
            return false;
        }

        $bot_list = (string) Configuration::get('ARTCOKIECHOICESPRO_SEO_BOTS');

        if ($bot_list === '') {
            $bot_list = $this->getDefaultSeoBotList();
        }

        foreach ($this->parseSeoBotList($bot_list) as $bot) {
            if (stripos((string) $_SERVER['HTTP_USER_AGENT'], $bot) !== false) {
                return true;
            }
        }

        return false;
    }

    protected function getCookieCategoriesForFront($id_lang)
    {
        $category_defaults = $this->getDefaultCookieCategoryTexts();
        $categories = [];

        $categories[] = $this->buildCookieCategoryForFront('necessary', $id_lang, $category_defaults, true);

        foreach ($this->getCookieCategoryKeys() as $category_key) {
            if ($category_key === 'other' || $this->getCookieCategoryActiveValue($category_key) !== 1) {
                continue;
            }

            $categories[] = $this->buildCookieCategoryForFront($category_key, $id_lang, $category_defaults, false);
        }

        if ($this->mediaRules()) {
            $categories[] = [
                'key' => 'media', 'label' => $this->l('External media'),
                'description' => $this->l('Load embedded videos, maps and social content from external providers.'),
                'required' => false, 'google' => [], 'microsoft' => [],
            ];
        }

        if (in_array('block', $this->fontModes(), true)) {
            $categories[] = [
                'key' => 'fonts', 'label' => $this->l('External fonts'),
                'description' => $this->l('Load fonts and icons from external providers who may receive your IP address.'),
                'required' => false, 'google' => [], 'microsoft' => [],
            ];
        }

        if ($this->getCookieCategoryActiveValue('other') === 1) {
            $categories[] = $this->buildCookieCategoryForFront('other', $id_lang, $category_defaults, false);
        }

        return $categories;
    }

    protected function buildCookieCategoryForFront($category_key, $id_lang, $category_defaults, $required)
    {
        $config_key = Tools::strtoupper($category_key);
        $english_defaults = $category_defaults;
        $translated_label = $this->translateCookieCategoryText($category_key, 'label');
        $translated_description = $this->translateCookieCategoryText($category_key, 'description');
        $label = $this->getLocalizedConfigurationValue(
            'ARTCOKIECHOICESPRO_CAT_' . $config_key . '_LABEL',
            $id_lang,
            $translated_label
        );
        $description = $this->getLocalizedConfigurationValue(
            'ARTCOKIECHOICESPRO_CAT_' . $config_key . '_DESC',
            $id_lang,
            $translated_description
        );

        // Keep merchant labels and shorten only the built-in category names.
        if ($label === $english_defaults[$category_key]['label'] || strcasecmp($label, $translated_label) === 0) {
            $shortLabels = [
                'functional' => $this->l('Functional'),
                'analytics' => $this->l('Analytics'),
                'performance' => $this->l('Performance'),
                'marketing' => $this->l('Advertising'),
            ];
            $label = isset($shortLabels[$category_key]) ? $shortLabels[$category_key] : $translated_label;
        }

        if (
            $description === $english_defaults[$category_key]['description']
            && $translated_description !== $english_defaults[$category_key]['description']
        ) {
            $description = $translated_description;
        }

        return [
            'key' => $category_key,
            'label' => $label,
            'description' => $description,
            'required' => (bool) $required,
            'google' => $this->getGoogleConsentKeysForCategory($category_key),
            'microsoft' => $this->getMicrosoftConsentKeysForCategory($category_key),
        ];
    }

    protected function getGoogleConsentKeysForCategory($category_key)
    {
        $map = [
            'necessary' => ['security_storage'],
            'functional' => ['functionality_storage', 'personalization_storage'],
            'analytics' => ['analytics_storage'],
            'performance' => [],
            'marketing' => ['ad_storage', 'ad_user_data', 'ad_personalization'],
            'other' => [],
        ];

        return isset($map[$category_key]) ? $map[$category_key] : [];
    }

    protected function getMicrosoftConsentKeysForCategory($category_key)
    {
        $map = [
            'marketing' => ['ad_storage'],
        ];

        return isset($map[$category_key]) ? $map[$category_key] : [];
    }

    protected function translateCookieCategoryText($category_key, $field)
    {
        $translations = [
            'necessary' => [
                'label' => $this->l('Necessary cookies'),
                'description' => $this->l('Required for the shop to work and cannot be disabled.'),
            ],
            'functional' => [
                'label' => $this->l('Functional cookies'),
                'description' => $this->l('Help us provide enhanced features and remember your choices.'),
            ],
            'analytics' => [
                'label' => $this->l('Analytics cookies'),
                'description' => $this->l('Help us understand how customers use the shop.'),
            ],
            'performance' => [
                'label' => $this->l('Performance cookies'),
                'description' => $this->l('Help us measure and improve site performance.'),
            ],
            'marketing' => [
                'label' => $this->l('Advertising cookies'),
                'description' => $this->l('Allow personalized advertising and campaign measurement.'),
            ],
            'other' => [
                'label' => $this->l('Other cookies'),
                'description' => $this->l('Cover additional optional cookies not included in the other categories.'),
            ],
        ];

        if (isset($translations[$category_key][$field])) {
            return $translations[$category_key][$field];
        }

        $defaults = $this->getDefaultCookieCategoryTexts();

        return isset($defaults[$category_key][$field]) ? $defaults[$category_key][$field] : '';
    }

    public function getCmsLinks($lang = null)
    {
        if (!$lang) {
            $lang = $this->context->language->id;
        }

        $id_shop = (int) $this->context->shop->id;

        $cms_pages = CMS::getCMSPages(
            (int) $lang,
            null,
            true,
            $id_shop
        );

        $cms_options = [];
        foreach ($cms_pages as $cms) {
            $option = [];
            $option['name'] = $cms['meta_title'];
            $option['id'] = (int) $cms['id_cms'];
            $cms_options[] = $option;
        }

        $cms_options[] = [
            'name' => $this->l('Select CMS'),
            'id' => 0,
        ];

        return $cms_options;
    }

    private function previewSettings()
    {
        $assets = [];
        foreach (['css/artcookiechoicespro.css', 'js/cookiechoices-consentmode.js', 'js/banner-preview.js', 'css/banner-preview.css'] as $file) {
            $assets[basename($file)] = $this->_path . 'views/' . $file . '?v=' . sha1_file(__DIR__ . '/views/' . $file);
        }

        return [
            'data' => base64_encode(json_encode($this->bannerData(true))),
            'assets' => $assets,
        ];
    }

    private function bannerData($preview)
    {
        $active_lang = $this->context->language->id;
        $art_privacy_info = Configuration::get(Tools::strtoupper($this->name . '_TEXT'), $active_lang);
        $art_privacy_text_link = Configuration::get(Tools::strtoupper($this->name . '_LINKTXT'), $active_lang);
        $art_privacy_button = Configuration::get(Tools::strtoupper($this->name . '_BUTTUMTXT'), $active_lang);
        $art_reject_button_txt = Configuration::get(Tools::strtoupper($this->name . '_REJECT'), $active_lang);
        $art_customize_button_txt = Configuration::get(Tools::strtoupper($this->name . '_CUSTOMIZE'), $active_lang);
        $art_save_preferences_txt = Configuration::get(Tools::strtoupper($this->name . '_SAVE_PREFS'), $active_lang);
        $art_cancel_preferences_txt = $this->l('Cancel');
        $art_reject_all_txt = $this->l('Reject all');
        $art_accept_selection_txt = $this->l('Accept selection');
        $art_accept_all_txt = $this->l('Accept all');
        $art_cookie_preferences_title = $this->l('Cookie preferences');
        $art_privacy_cms = Configuration::get(Tools::strtoupper($this->name . '_PRIVACY_CMS'));
        $art_extactive = Configuration::get(Tools::strtoupper($this->name . '_EXTACTIVE'));
        $art_target = Configuration::get(Tools::strtoupper($this->name . '_TARGET'));
        $art_consentmode = Configuration::get(Tools::strtoupper($this->name . '_CONSENTMODE'));
        $art_consent_version = $this->getConsentVersion();
        $art_consent_log_enabled = !$preview && $this->isConsentLogEnabled() ? 1 : 0;
        $art_consent_log_url = $preview ? '' : $this->context->link->getModuleLink($this->name, 'consentlog', [], true);
        $art_consent_log_token = $preview ? '' : $this->getConsentLogToken();

        $iso = Tools::strtolower((string) $this->context->language->iso_code);
        $interfaces = $this->getDefaultInterfaceTexts();
        $notices = $this->getDefaultPrivacyNoticeTexts();
        $defaults = isset($interfaces[$iso]) ? $interfaces[$iso] : $interfaces['en'];
        $art_privacy_info = $art_privacy_info ?: (isset($notices[$iso]) ? $notices[$iso] : $notices['en']);
        $art_privacy_text_link = $art_privacy_text_link ?: $defaults['privacy_link'];
        $art_privacy_button = $art_privacy_button ?: $defaults['accept'];
        $art_reject_button_txt = $art_reject_button_txt ?: $defaults['reject'];
        $art_customize_button_txt = $art_customize_button_txt ?: $defaults['customize'];
        $art_save_preferences_txt = $art_save_preferences_txt ?: $defaults['save_preferences'];

        if ($preview) {
            $art_privacy_link = '#';
            $art_target = '_self';
        } elseif ($art_extactive == 0) {
            $art_privacy_link = $this->context->link->getCMSLink((int) $art_privacy_cms);
        } else {
            $art_privacy_link = Configuration::get(Tools::strtoupper($this->name . '_PRIVACY_EXT'), $active_lang);
        }

        $style = $this->bannerStyle();
        if (!$preview && $style === '2') {
            $art_customize_button_txt = $this->l('Show details');
        } elseif (!$preview && $style === '3') {
            $art_customize_button_txt = $this->l('Find out more');
        }

        $categories = $this->getCookieCategoriesForFront((int) $active_lang);
        foreach ($categories as $index => $category) {
            $categories[$index]['label'] = $this->bannerPlainText($category['label']);
            $categories[$index]['description'] = $this->bannerPlainText($category['description']);
        }

        $position = Configuration::get('ARTCOKIECHOICESPRO_POSITION');
        $layout = [
            'style' => (int) $style,
            'position' => in_array($position, $this->bannerPositions(), true) ? $position : 'bottom',
            'colours' => $this->bannerColours(),
            'shadow' => (bool) Configuration::get('ARTCOKIECHOICESPRO_SHADOW'),
            'title' => $this->bannerPlainText($this->l('This website uses cookies')),
            'save' => $this->bannerPlainText($art_save_preferences_txt),
        ];
        if ($preview) {
            $layout['preview'] = true;
            $layout['details'] = $this->bannerPlainText($this->l('Show details'));
            $layout['more'] = $this->bannerPlainText($this->l('Find out more'));
        }

        return [
            'notice' => $this->bannerPlainText($art_privacy_info),
            'accept' => $this->bannerPlainText($art_privacy_button),
            'policy' => $this->bannerPlainText($art_privacy_text_link),
            'href' => $art_privacy_link,
            'target' => $art_target,
            'reject' => $this->bannerPlainText($art_reject_button_txt),
            'customize' => $this->bannerPlainText($art_customize_button_txt),
            'cancel' => $this->bannerPlainText($art_cancel_preferences_txt),
            'rejectAll' => $this->bannerPlainText($art_reject_all_txt),
            'acceptSelection' => $this->bannerPlainText($art_accept_selection_txt),
            'acceptAll' => $this->bannerPlainText($art_accept_all_txt),
            'title' => $this->bannerPlainText($art_cookie_preferences_title),
            'categories' => $categories,
            'consentMode' => (int) $art_consentmode,
            'version' => $art_consent_version,
            'logEnabled' => $art_consent_log_enabled,
            'logUrl' => $art_consent_log_url,
            'logToken' => $art_consent_log_token,
            'layout' => $layout,
        ];
    }

    /** Use the standard footer for missing or invalid settings. */
    private function useBodyBanner()
    {
        return Configuration::get('ARTCOKIECHOICESPRO_BODY_BANNER') === '1';
    }

    /** Render the banner once on layouts with a custom footer. */
    public function hookDisplayBeforeBodyClosingTag()
    {
        return $this->useBodyBanner() ? $this->cookiesBar() : '';
    }

    public function cookiesBar()
    {
        if ($this->bannerRendered || $this->isSeoBotRequest()) {
            return '';
        }

        $arturi = Tools::getHttpHost(true) . __PS_BASE_URI__;
        $banner = json_encode($this->bannerData(false));
        if ($banner === false) {
            return '';
        }

        $this->smarty->assign([
            'art_module_version' => sha1_file(__DIR__ . '/views/js/cookiechoices-consentmode.js'),
            'arturi' => $arturi,
            'art_banner_base64' => base64_encode($banner),
        ]);

        $html = $this->display(__FILE__, 'artcookiechoices.tpl');
        $this->bannerRendered = trim($html) !== '';

        return $html;
    }

    public function hookDisplayHeader($params)
    {
        if ($this->isSeoBotRequest()) {
            return '';
        }

        $arturi = Tools::getHttpHost(true) . __PS_BASE_URI__;
        $art_consentmode = (int) Configuration::get(Tools::strtoupper($this->name . '_CONSENTMODE'));
        $art_consent_version = $this->getConsentVersion();
        $settings = $this->trackingSettings();
        $basic = $this->usesBasicConsent();
        $measurement = $basic && $art_consentmode ? $this->basicMeasurementId($settings['GA4_ID']) : '';
        $matomo = $this->activeMatomo();
        $matomoMode = '';
        if ($matomo && $matomo->usesCookieChoices()) {
            $matomoMode = in_array($settings['MATOMO_MODE'], ['advanced', 'basic', 'cookieless'], true)
                ? $settings['MATOMO_MODE'] : 'basic';
        }
        $tracking = [
            'fonts' => $this->fontModes(),
            'media' => $this->mediaConfig(),
            'matomoMode' => $matomoMode,
            'matomo' => $matomoMode !== '' ? (int) $settings['CLEAR_MATOMO'] : 0,
            'mode' => (int) $art_consentmode,
            'basic' => (int) $basic,
            'measurement' => $measurement,
            'version' => (string) $art_consent_version,
            'categories' => [],
            'ga' => (int) $settings['CLEAR_GA'],
            'ads' => (int) $settings['CLEAR_ADS'],
            'meta' => (int) $settings['CLEAR_META'],
            'clarity' => (int) $settings['CLEAR_CLARITY'],
        ];
        foreach ($this->getCookieCategoriesForFront((int) $this->context->language->id) as $category) {
            $tracking['categories'][] = array_intersect_key($category, array_flip(['key', 'required', 'google', 'microsoft']));
        }
        $this->smarty->assign([
            // Keep the banner stylesheet independent of stale theme CSS bundles.
            'acc_banner_css' => $this->_path . 'views/css/artcookiechoicespro.css?v='
                . sha1_file(__DIR__ . '/views/css/artcookiechoicespro.css'),
            'acc_local_fonts' => $this->localFontUrl(),
            'art_tracking' => base64_encode(json_encode($tracking)),
            'arturi' => pSQL($arturi),
        ]);

        return $this->display(__FILE__, 'artcookiesheader.tpl');
    }

    public function showUnsubscribe()
    {
        if ($this->isSeoBotRequest()) {
            return '';
        }

        $link = $this->context->link->getModuleLink(
            $this->name,
            'disallow',
            [
                'token' => md5(_COOKIE_KEY_ . $this->name),
            ],
            true
        );

        $this->smarty->assign([
            'link' => $link,
        ]);

        return $this->display(__FILE__, 'unsubscribe.tpl');
    }

    public function showAccountPreferencesLink()
    {
        if ($this->isSeoBotRequest()) {
            return '';
        }

        $link = $this->context->link->getModuleLink(
            $this->name,
            'disallow',
            [
                'token' => md5(_COOKIE_KEY_ . $this->name),
            ],
            true
        );

        $this->smarty->assign([
            'link' => $link,
        ]);

        return $this->display(__FILE__, 'account-preferences.tpl');
    }

    public function hookDisplayFooterBefore()
    {
        $out = '';
        $position = Configuration::get(Tools::strtoupper($this->name . '_REVOKE'));

        if ($position == 1) {
            $out .= $this->showUnsubscribe();
        }

        return $out;
    }

    public function hookDisplayFooter()
    {
        $out = '';
        $position = Configuration::get(Tools::strtoupper($this->name . '_REVOKE'));
        if (!$this->useBodyBanner()) {
            $out .= $this->cookiesBar();
        }

        if ($position == 2) {
            $out .= $this->showUnsubscribe();
        }

        return $out;
    }

    public function hookDisplayFooterAfter()
    {
        $out = '';
        $position = Configuration::get(Tools::strtoupper($this->name . '_REVOKE'));

        if ($position == 3) {
            $out .= $this->showUnsubscribe();
        }
        return $out;
    }

    public function hookDisplayCustomerAccount()
    {
        return $this->showAccountPreferencesLink();
    }

    public function hookCookiesDisable()
    {
        $out = '';
        $position = Configuration::get(Tools::strtoupper($this->name . '_REVOKE'));

        if ($position == 4) {
            $out .= $this->showUnsubscribe();
        }
        return $out;
    }
}
