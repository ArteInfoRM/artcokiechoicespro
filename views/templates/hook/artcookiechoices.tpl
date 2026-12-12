{*
**
*  2009-2026 Tecnoacquisti.com
*
*  For support feel free to contact us on our website at http://www.arteinformatica.eu
*
*  @author    Arte e Informatica <shop@tecnoacquisti.com>
*  @copyright 2009-2026 Arte e Informatica
*  @license   One Paid Licence By WebSite Using This Module. No Rent. No Sell. No Share.
*
*}

{literal}
<script src="{/literal}{$arturi|escape:'htmlall':'UTF-8'}{literal}modules/artcokiechoicespro/views/js/cookiechoices-consentmode.js?v={/literal}{$art_module_version|escape:'url'}{literal}"></script>
{/literal}
{literal}
<script>
  document.addEventListener('DOMContentLoaded', function(event) {
    var artCookieCategories = JSON.parse(window.atob('{/literal}{$art_cookie_categories_base64|escape:'javascript':'UTF-8'}{literal}'));
    cookieChoices.showCookieConsentBar('{/literal}{$art_privacy_info|escape:'javascript':'UTF-8'}{literal}',
        '{/literal}{$art_privacy_button|escape:'javascript':'UTF-8'}{literal}', '{/literal}{$art_privacy_text_link|escape:'javascript':'UTF-8'}{literal}', '{/literal}{$art_privacy_link|escape:'javascript':'UTF-8'}{literal}', '{/literal}{$art_target|escape:'javascript':'UTF-8'}{literal}', '{/literal}{$art_reject_button_txt|escape:'javascript':'UTF-8'}{literal}', '{/literal}{$art_customize_button_txt|escape:'javascript':'UTF-8'}{literal}', '{/literal}{$art_cancel_preferences_txt|escape:'javascript':'UTF-8'}{literal}', '{/literal}{$art_reject_all_txt|escape:'javascript':'UTF-8'}{literal}', '{/literal}{$art_accept_selection_txt|escape:'javascript':'UTF-8'}{literal}', '{/literal}{$art_accept_all_txt|escape:'javascript':'UTF-8'}{literal}', '{/literal}{$art_cookie_preferences_title|escape:'javascript':'UTF-8'}{literal}', '#', artCookieCategories, {/literal}{$art_consentmode|intval}{literal}, '{/literal}{$art_consent_version|escape:'javascript':'UTF-8'}{literal}', {/literal}{$art_consent_log_enabled|intval}{literal}, '{/literal}{$art_consent_log_url|escape:'javascript':'UTF-8'}{literal}', '{/literal}{$art_consent_log_token|escape:'javascript':'UTF-8'}{literal}');
 });
</script>
{/literal}
