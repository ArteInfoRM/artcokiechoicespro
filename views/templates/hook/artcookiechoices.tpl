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

<script src="{$arturi|escape:'htmlall':'UTF-8'}modules/artcokiechoicespro/views/js/cookiechoices-consentmode.js?v={$art_module_version|escape:'url'}"></script>
<script>
  document.addEventListener('DOMContentLoaded', function () {
    var banner = JSON.parse(window.atob('{$art_banner_base64|escape:'javascript':'UTF-8'}'));
    cookieChoices.showBanner(banner);
  });
</script>
