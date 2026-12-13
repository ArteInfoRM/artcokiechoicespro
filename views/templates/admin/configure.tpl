{*
**
*  2009-2026 Tecnoacquisti.com
*
*  For support feel free to contact us on our website at http://www.arteinformatica.eu
*
*  @author    Arte e Informatica <shop@tecnoacquisti.com>
*  @copyright 2009-2026 Arte e Informatica
*  @version   1.0.0
*  @license   One Paid Licence By WebSite Using This Module. No Rent. No Sell. No Share.
*
*}

{* Initial alert *}
{include file='module:artcokiechoicespro/views/templates/admin/allert.tpl'}

<ul class="nav nav-tabs" role="tablist">
  <li class="{$active_1|escape:'htmlall':'UTF-8'}">
    <a href="#template_1" role="tab" data-toggle="tab">
      {l s='Basic settings' mod='artcokiechoicespro'}
    </a>
  </li>
  <li class="{$active_2|escape:'htmlall':'UTF-8'}">
    <a href="#template_2" role="tab" data-toggle="tab">
      {l s='Advanced settings' mod='artcokiechoicespro'}
    </a>
  </li>
  <li class="{$active_5|escape:'htmlall':'UTF-8'}">
    <a href="#template_5" role="tab" data-toggle="tab">{l s='Preventive blocking' mod='artcokiechoicespro'}</a>
  </li>
  <li class="{$active_3|escape:'htmlall':'UTF-8'}">
    <a href="#template_3" role="tab" data-toggle="tab">
      {l s='Consent log' mod='artcokiechoicespro'}
    </a>
  </li>
  <li class="{$active_4|escape:'htmlall':'UTF-8'}">
    <a href="#template_4" role="tab" data-toggle="tab">
      {l s='Documentation' mod='artcokiechoicespro'}
    </a>
  </li>
</ul>

<!-- Tab panes -->
<div class="tab-content">
  <div class="tab-pane {$active_1|escape:'htmlall':'UTF-8'}" id="template_1">
    {* HelperForm escapes multilingual inputs. Status messages use fixed translations. *}
    {$basic_setting nofilter}
  </div>

  <div class="tab-pane {$active_2|escape:'htmlall':'UTF-8'}" id="template_2">
    {* HelperForm escapes tracking and design fields. Status messages use fixed translations. *}
    {$advanced_setting nofilter}
    {include file='module:artcokiechoicespro/views/templates/admin/banner-preview.tpl'}
  </div>

  <div class="tab-pane {$active_5|escape:'htmlall':'UTF-8'}" id="template_5">
    {* HelperForm escapes field values and renders the validated settings. *}
    {$media_setting nofilter}
  </div>

  <div class="tab-pane {$active_3|escape:'htmlall':'UTF-8'}" id="template_3">
    {* HelperForm renders fixed retention options and a boolean switch with translated feedback. *}
    {$consent_log_setting nofilter}
    {include file='module:artcokiechoicespro/views/templates/admin/consent-export.tpl'}
  </div>

  <div class="tab-pane {$active_4|escape:'htmlall':'UTF-8'}" id="template_4">
    {include file='module:artcokiechoicespro/views/templates/admin/documentation.tpl'}
  </div>
</div>

<p style="text-align: center;">
  {include file='module:artcokiechoicespro/views/templates/admin/copyright.tpl'}
</p>

{literal}
<script>
(function () {
  document.querySelectorAll('#template_1 textarea, #template_1 input[type="text"]').forEach(function (input) {
    var field = /^ARTCOKIECHOICESPRO_(TEXT|LINKTXT|BUTTUMTXT|REJECT|CUSTOMIZE|SAVE_PREFS)_\d+$/.exec(input.name);
    if (field) input.maxLength = field[1] === 'TEXT' ? 8000 : 512;
  });
  var fontMode = document.getElementById('ACC_FONT_GOOGLE');
  var fontUrls = document.getElementById('ACC_FONT_URLS');
  if (fontMode && fontUrls) {
    fontUrls.maxLength = 16000;
    function validateFonts() {
      var local = fontMode.value === 'local';
      var urls = fontUrls.value.split(/\r?\n/).map(function (line) { return line.trim(); }).filter(Boolean);
      fontUrls.required = local;
      var valid = urls.length <= 8 && (!local || urls.length > 0) && urls.every(function (url) {
        return /^https:\/\/fonts\.googleapis\.com\/css2?\?[A-Za-z0-9%+,:;@._=&\/~\-]{1,2048}$/.test(url)
          && /[?&]family=[A-Za-z0-9]/.test(url) && !/[?&]text=/i.test(url);
      });
      fontUrls.setCustomValidity(valid ? '' : 'https://fonts.googleapis.com/css2?family=Roboto&display=swap');
    }
    fontMode.addEventListener('change', validateFonts);
    fontUrls.addEventListener('input', validateFonts);
    validateFonts();
  }
  var hosts = document.getElementById('ACC_BLOCK_HOSTS');
  if (hosts) {
    var domain = '[a-zA-Z0-9](?:[a-zA-Z0-9\\-]{0,61}[a-zA-Z0-9])?';
    var host = '(?:' + domain + '\\.)+[a-zA-Z]{2,63}';
    hosts.pattern = '\\s*' + host + '(?:\\s*,\\s*' + host + ')*\\s*';
    hosts.maxLength = 1024;
    var custom = document.querySelectorAll('input[name="ACC_BLOCK_CUSTOM"]');
    function updateRequired() {
      hosts.required = !!document.querySelector('input[name="ACC_BLOCK_CUSTOM"][value="1"]:checked');
    }
    custom.forEach(function (input) { input.addEventListener('change', updateRequired); });
    updateRequired();
  }
  document.querySelectorAll('#template_5 input[type="text"]:not(#ACC_BLOCK_HOSTS)').forEach(function (input) {
    input.maxLength = 240;
    input.pattern = '(?:[^<>{}]|\\{service\\})*';
  });
  var id = document.getElementById('ARTCOKIECHOICESPRO_GA4_ID');
  if (id) {
    id.pattern = '[Gg]-[a-zA-Z0-9]{4,32}';
    id.maxLength = 34;
  }
}());
</script>
{/literal}
