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

<link rel="stylesheet" href="{$acc_preview.assets['banner-preview.css']|escape:'htmlall':'UTF-8'}">
<button type="button" class="btn btn-default" id="acc-preview-open">
  <i class="icon-eye-open" aria-hidden="true"></i> {l s='Preview banner' mod='artcokiechoicespro'}
</button>
<dialog id="acc-preview-dialog" aria-labelledby="acc-preview-title" data-banner="{$acc_preview.data|escape:'htmlall':'UTF-8'}">
  <div class="acc-preview-toolbar">
    <strong id="acc-preview-title">{l s='Preview banner' mod='artcokiechoicespro'}</strong>
    <select aria-label="{l s='Banner style' mod='artcokiechoicespro'}"></select>
    <button type="button" data-width="desktop" aria-pressed="true">{l s='Desktop' mod='artcokiechoicespro'}</button>
    <button type="button" data-width="mobile" aria-pressed="false">{l s='Mobile' mod='artcokiechoicespro'}</button>
    <button type="button" id="acc-preview-reset">{l s='Show again' mod='artcokiechoicespro'}</button>
    <button type="button" id="acc-preview-close">{l s='Close' mod='artcokiechoicespro'}</button>
  </div>
  <p>{l s='Preview uses the current design and saved content. Consent choices are not stored.' mod='artcokiechoicespro'}</p>
  <iframe sandbox="allow-scripts" referrerpolicy="no-referrer" title="{l s='Preview banner' mod='artcokiechoicespro'}"></iframe>
</dialog>
<template id="acc-preview-source" data-engine="{$acc_preview.assets['cookiechoices-consentmode.js']|escape:'htmlall':'UTF-8'}" data-client="{$acc_preview.assets['banner-preview.js']|escape:'htmlall':'UTF-8'}">
  <link rel="stylesheet" href="{$acc_preview.assets['artcookiechoicespro.css']|escape:'htmlall':'UTF-8'}">
  <style>{literal}
    body { margin: 0; background: #e8ebee; font: 14px/1.5 Arial, sans-serif; }
    *, *::before, *::after { box-sizing: border-box; }
  {/literal}</style>
</template>
<script src="{$acc_preview.assets['banner-preview.js']|escape:'htmlall':'UTF-8'}"></script>
