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

<div class="panel acc-guide">
  <h3><i class="icon-book" aria-hidden="true"></i> {l s='Setup guide' mod='artcokiechoicespro'}</h3>
  <p>
    <a class="btn btn-primary" href="{$module_dir|escape:'htmlall':'UTF-8'}documentation/README.html" target="_blank" rel="noopener noreferrer">
      <i class="icon-book" aria-hidden="true"></i> README
    </a>
    <a class="btn btn-default" href="{$module_dir|escape:'htmlall':'UTF-8'}documentation/CHANGELOG.html" target="_blank" rel="noopener noreferrer">
      <i class="icon-history" aria-hidden="true"></i> CHANGELOG
    </a>
  </p>
  <hr>
  <h4>1. {l s='Basic settings' mod='artcokiechoicespro'}</h4>
  <p>{l s='Set the banner text, policy link and optional categories for each shop. Check the translations in every active language.' mod='artcokiechoicespro'}</p>
  <p>{l s='In Design > Positions, place Cookiechoices before GA4, Google Tag Manager and Google Ads in displayHeader.' mod='artcokiechoicespro'}</p>
  <h4>2. {l s='Advanced settings' mod='artcokiechoicespro'}</h4>
  <p><strong>Google Consent Mode</strong></p>
  <ul>
    <li>{l s='Basic loads managed GA4 after Analytics consent. First enable Consent Mode and Analytics in Basic settings. With Free GA4 1.1.2, leave the ID blank here. Otherwise enter your G- ID. Disable duplicate loaders.' mod='artcokiechoicespro'}</li>
    <li>{l s='Advanced keeps the existing Google tags. They may send requests without cookies before consent.' mod='artcokiechoicespro'}</li>
  </ul>
  <p><strong>Matomo</strong></p>
  <p>{l s='In Tec Matomo, select Art Cookie Choices Pro. Basic waits for Analytics consent. Advanced starts without cookies. Cookieless always measures without cookies.' mod='artcokiechoicespro'}</p>
  <h4>3. {l s='Preventive blocking' mod='artcokiechoicespro'}</h4>
  <p>{l s='Enable blocking for each video, map or social provider. Add custom iframe hosts without paths. The placeholder button grants consent to all protected media. Use {service} in its text to show the provider.' mod='artcokiechoicespro'}</p>
  <p><strong>{l s='External fonts' mod='artcokiechoicespro'}</strong></p>
  <p>{l s='Font consent is separate. To cache Google Fonts, select one shop, enter one stylesheet URL per line and save. Leave blocking off for locally hosted fonts. Check external CSS and JavaScript kits separately.' mod='artcokiechoicespro'}</p>
  <h4>4. {l s='Consent log' mod='artcokiechoicespro'}</h4>
  <p>{l s='Logging is optional. Choose 6, 12 or 24 months of retention. Filter by date or action and export CSV, JSON or XML.' mod='artcokiechoicespro'}</p>
  <hr>
  <h4>{l s='Preferences and withdrawal' mod='artcokiechoicespro'}</h4>
  <p>{l s='The footer and account links reopen preferences. Opening the URL below immediately refuses optional cookies. Use it only for direct withdrawal.' mod='artcokiechoicespro'}</p>
  <div class="form-group">
    <label for="acc-withdrawal-url">{l s='Direct withdrawal URL' mod='artcokiechoicespro'}</label>
    <input id="acc-withdrawal-url" class="form-control" type="text" readonly value="{$link|escape:'htmlall':'UTF-8'}">
  </div>
  <p>{l s='Choose which providers to clean up in Advanced settings. The browser can only delete accessible cookies. Session, cart and consent cookies are preserved.' mod='artcokiechoicespro'}</p>
  <div class="alert alert-info">
    <strong>{l s='Checks after saving' mod='artcokiechoicespro'}</strong>
    <p>{l s='Clear the shop cache and open a private window. In developer tools, check requests and cookies before choosing, after rejection, after accepting one category and after withdrawal. Reload after each change.' mod='artcokiechoicespro'}</p>
  </div>
  <a href="https://help.tecnoacquisti.com/" target="_blank" rel="noopener noreferrer">Tecnoacquisti.com® Help Center (IT)</a>
</div>
