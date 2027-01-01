# Art Cookie Choices Pro

Art Cookie Choices Pro is a PrestaShop module by Tecnoacquisti.com® / Arte e
Informatica for managing a GDPR-oriented cookie banner with granular consent
preferences.

The module is designed for PrestaShop 1.7.8.x / 8.x / 9.x, including both Classic and
Hummingbird-based themes. It supports Google Consent Mode v2 and Microsoft UET
Consent Mode without requiring core overrides.

## Preventive blocking

Run the native module upgrade to register actionOutputHTMLBefore. Clear compiled templates, combined assets and page caches. Open **Preventive blocking** and enable the iframe services that should wait for consent. YouTube (including youtube-nocookie), Vimeo, Google Maps, Facebook, Instagram, TikTok and Spotify are enabled by default. To include another provider, enable custom domains and enter exact hostnames separated by commas. Include each subdomain separately.

Customize the title, message and both button labels for each shop language. Use {service} to identify the provider. Keep the consent button explicit. It authorizes **all enabled external media** without changing analytics or advertising choices. Visitors can also open preferences, reject or withdraw consent. Withdrawal unloads the affected players and cannot undo earlier requests. A previously saved selection without the media permission leaves media blocked.

Use Art Fast YouTube 1.0.8 for shop-hosted images and Tec Extra Info 1.4.2 for product galleries and Shorts. Test with a fresh browser session, after rejection, acceptance and withdrawal. Check network requests for each integration. The blocker targets iframe sources and integrated players. Standalone images, scripts, social SDKs, preconnect hints and custom injection methods can require separate integration. Check the theme renders the header and footer hooks.

### External fonts

Under **Preventive blocking**, select a policy for Google Fonts, Google Material Icons / Symbols, Font Awesome CDN and Adobe Fonts. All four settings default to disabled so existing storefronts keep their typography. If Tec Theme already hosts your fonts locally, leave those settings disabled. Local shop files are left untouched.

- **Disabled** keeps the original resources.
- **Wait for external font consent** defers matching stylesheet links, preloads, connection hints and inline CSS references until the visitor grants **External fonts**. This optional category is independent of external media and Google Consent Mode. Check fallback fonts and icon-only controls before enabling it. Withdrawal removes the managed links and disables the managed inline references. Previously downloaded files may remain in the browser cache.
- **Local cache** is available for Google Fonts. In a single shop context, paste the exact HTTPS Google Fonts stylesheet URLs used by your theme, one per line (up to eight). For example, use `https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap`. Include all families and weights. Save to fetch the stylesheets, WOFF2 files and licenses on the server. Saving again refreshes the cache. If a download or validation fails the new bundle is not activated. Missing variants fall back to the theme font stack. Matching remote Google Fonts links stay disabled even after consent.

**Tec Theme integration (PrestaShop 8.x / 9.x).** Preventive blocking shows whether the active Tec Theme module has local fonts for the selected shop. Save the Google Fonts URLs again after updating the theme bundle. Cookiechoices fetches the stylesheet and licenses, reuses verified matching WOFF2 files and adds only missing variants when the page loads the matching theme stylesheet. Matching includes family, weight, style, stretch and Unicode range. A complete fallback is kept for pages without that stylesheet and when Tec Theme is disabled. Other providers retain their own consent settings.

The independent cache implementation in `classes/LocalGoogleFonts.php` is adapted from Tec Theme under AFL-3.0. It requires PHP cURL, OpenSSL, outbound HTTPS to fonts.googleapis.com, fonts.gstatic.com and raw.githubusercontent.com, and write access to `img/artcokiechoicespro/fonts/`. Bundles are versioned by shop and content. Keep license files with each bundle. Old bundles remain available to cached pages.

Use separate links for Material Icons and text fonts. Review mixed stylesheets, third-party JavaScript kits, HTTP Link headers, CSS files loaded separately and scripts that insert resources before the banner runs. The module cannot inspect every nested request. After upgrade, clear page and asset caches and check actual requests in a fresh browser session before and after consent and withdrawal.

## Features

- Cookie banner with accept, reject, customize and close actions.
- Dedicated cookie preferences popup with category-level consent choices.
- Footer link and customer account link to reopen cookie preferences.
- Direct withdrawal link protected by the module token.
- Granular preferences stored in `displayCookieConsentPreferences`.
- Backward-compatible consent flag stored in `displayCookieConsent`.
- Consent version stored in `displayCookieConsentVersion`, with an automatic counter enabled by default.
- Consent preference cookies expire after six months and use `SameSite=Lax`, with `Secure` on HTTPS pages.
- Optional lightweight server-side consent log with anonymized IP, hashed technical identifiers, consent action and retention cleanup.
- Configurable banner position: top, bottom or center.
- Configurable optional cookie categories:
  - Functional cookies
  - Analytics cookies
  - Performance cookies
  - Advertising cookies
  - Other cookies
- Google Consent Mode v2 support.
- Microsoft UET Consent Mode support.
- SEO protection that hides cookie UI from configured crawler user agents.
- Localized installation defaults for English, Italian, Spanish, French and German.
- Module translations aligned for English, Italian, Spanish, French, German,
  British English and Polish.
- Theme-friendly markup and CSS, with a native account-page tile layout.

## Compatibility

| PrestaShop version | Status |
| --- | --- |
| 1.7.8.x | Supported |
| 8.x | Supported |
| 9.x | Supported |
| 1.6.x | Not supported |

## Optional read-only MCP tool

On PrestaShop 8.2.x / 9.x with PHP 8.1 or later and the official
`ps_mcp_server`, an administrator can discover and enable
`artcokiechoicespro-get_consent_settings`. After a file-only update, refresh
module discovery in MCP Server and reconnect the client. A Reader can call
the tool with an empty object (`{}`) in the current shop.

An `ok` response includes `id_shop`, the banner category keys and required
flags, media blocking switches (including `maps`), a count of distinct
configured custom domains and font modes (`off`, `block` or `local`).
An invalid custom domain list returns a null count. The switches describe
the configured policy. They do not indicate whether a visitor accepted a
category or whether a particular page loaded an external resource.

The tool rejects arguments, including shop overrides. It returns
`unavailable` outside a single active shop with both modules enabled,
`invalid_arguments` for unexpected arguments reaching the method and
`error` on an internal failure. It does not read consent logs, disclose
hostnames or visitor choices, change settings or contact providers.

## Installation

1. Download the release ZIP package.
2. In the PrestaShop back office, open Modules > Module Manager.
3. Upload and install the ZIP package.
4. Configure banner copy, button labels, privacy link, categories and consent mode.

Release ZIP files are built from Git tags and use the `artcokiechoicespro/`
archive prefix, so the module extracts into the expected directory name.

## Banner styles

Choose **Advanced → Banner style** to change the layout.

- **Style 1** keeps the classic banner. This remains the default for existing and new shops.
- **Style 2** displays a grid of checkboxes. Necessary cookies are centered above the grid of optional categories. **Show details** opens the preferences dialog.
- **Style 3** displays switches. **Find out more** opens the same dialog.
- **Style 4** uses a compact bar with the notice and actions side by side when space allows. **Customize** opens the preferences dialog.
- **Style 5** shows an accordion. Expand a category to read its description independently of its switch. **Save preferences** confirms the current selection.
- **Style 6** uses a floating card with **Customize** below the two decision buttons. Choose **Bottom left** or **Bottom right** to anchor it in a corner.

All styles use the background, text, position, shadow and button settings in **Advanced**. Accept and Reject share the same button and text colours. Styles 2, 3 and 5 show the enabled categories when optional cookies are available. Necessary cookies stay selected. The banner and preferences dialog use compact default labels and place Other cookies last when enabled. Custom category names are preserved. In styles 2 and 3, selecting an optional category reveals **Save preferences**. Opening the dialog carries over pending choices. Visitors can cancel the dialog without losing their banner selections.

### Preview the banner

In **Advanced**, click **Preview banner** below the style selector. The preview uses the current form values for style, colours, position and shadow, together with the saved notice and categories. Switch between desktop and mobile to check the layout. Changing the style in the preview also updates the form. Save the settings to publish the change.

The preview runs in an isolated frame without shop theme styles, tracking or consent storage. **Show again** restores the banner after a decision. The policy link stays inside the preview.

## Cookie Preferences

On the first visit, only necessary cookies are selected. Optional categories
start unchecked because consent requires an active choice. Preselected boxes
could make an untouched setting look like permission. The same rule applies
when a visitor needs to make a new choice.

**Accept all** allows every available optional category, including those
shown unchecked. **Reject all** keeps only necessary cookies. To allow just
analytics, for example, select Analytics and save the selection. Changing a
checkbox alone does not save consent.

New installations use these button labels in each supported language.
Existing shops keep their saved labels. To adopt the new wording, edit the
accept and reject button texts for each language in the module settings.

The customize button opens a dedicated preferences popup. Its footer includes:

- Cancel: discards unsaved changes and closes the popup.
- Reject all: rejects all optional categories.
- Accept selection: saves the selected categories.
- Accept all: accepts every category.

The footer and account-page links open the preferences popup instead of resetting
cookies immediately. Reopening the popup restores saved choices. The direct
withdrawal URL in the Documentation tab records a refusal of optional cookies.
The visitor can change that choice through the footer or account link.

Consent choices are stored for six months. The module stores a consent version
in the visitor cookie and, by default, increments it automatically when module
settings are saved. Existing visitors will then be asked to review their
preferences again after relevant banner, category, provider or policy changes.

The automatic consent version counter is available in the advanced
configuration and is enabled by default.

## Server-Side Consent Log

The server-side consent log is disabled by default. When enabled, the module
stores a lightweight proof record for each changed consent choice:

- Shop ID, guest ID and customer ID when the customer is logged in.
- Consent version, action and normalized category preferences.
- Anonymized IP address.
- SHA-256 hashes of the IP address, user agent and full consent record.

The module does not store the full IP address or the full user agent in the log
table. Retention can be configured to 6, 12 or 24 months; cleanup runs
automatically when a new consent record is written. The default retention is
12 months.

The Consent log tab includes log configuration and export. Merchants can
download the minimized consent log in CSV, JSON or XML format, optionally
filtered by date range and consent action. The consent version is included in
the exported file.

## Account Page Link

The module registers `displayCustomerAccount` and adds a standard account-page
tile. The tile uses the native PrestaShop account layout classes and a Material
Icons icon for visual consistency with Classic and Hummingbird themes.

## SEO Protection

SEO protection is enabled by default. When the request user agent matches a
configured crawler signature, the module does not render the banner, preferences
popup, CSS, or preference links.

The default crawler list includes:

```text
Googlebot
Google-InspectionTool
AdsBot-Google
Mediapartners-Google
bingbot
BingPreview
AdIdxBot
MicrosoftPreview
DuckDuckBot
YandexBot
Applebot
facebookexternalhit
facebot
Twitterbot
LinkedInBot
Pinterestbot
```

The list accepts one signature per line. Comma-separated values are also
accepted. Matching is case-insensitive.

## Localized Defaults

On installation, the module preconfigures banner text and the following labels
for English, Italian, Spanish, French, German and Polish:

- Privacy link text
- Reject button text
- Accept button text
- Customize button text
- Save preferences button text

Any other active language falls back to English. Existing merchant-customized
texts are not overwritten by upgrades.

The module translation files also include the same interface keys for English,
Italian, Spanish, French, German, British English and Polish, so back-office and
front-office labels remain available through the PrestaShop translation system.

## Google Consent Mode and cookie removal

Keep Cookiechoices first in `displayHeader`. Enable Consent Mode in Basic
settings and select the Google mode separately from the settings tab.

### Advanced

This is the default for new and existing shops. Keep your existing tag loader.
Cookiechoices sets consent defaults in the header and updates them when choices
change. Google tags may send cookieless requests while consent is denied.

### Basic for GA4

1. Enable the Analytics category and Consent Mode, then select Basic.
2. With active Free GA4 1.1.2, configure the measurement ID in Free GA4 and
   leave the Cookiechoices ID blank. Upgrade older Free GA4 versions first.
   Without Free GA4, enter the GA4 measurement ID in Cookiechoices. This
   standalone loader configures GA4 without adding e-commerce events.
3. Disable any other GA4 or GTM loader in the theme, tag manager or third-party
   modules. Basic controls the integrated GA4 loader only. Independent Google
   Ads, Meta, Clarity and other scripts need their own consent integration.
4. Save, clear shop and asset caches and check a fresh browser session.
   No managed GA4 tag should load before Analytics consent. Accept Analytics,
   check for a single loader, then withdraw and reload to verify it stays off.

On withdrawal the module disables the managed measurement ID and sends the
consent update to an already loaded tag. The script remains in memory until
navigation. Free GA4 skips events while consent is denied and does not replay
them later. Basic does not unload arbitrary scripts or retract earlier requests.

### Selective cookie removal

Each provider has a separate switch, enabled by default. When consent is absent
or withdrawn, the browser attempts to expire matching first-party cookies at
page load and when choices change.

| Category | Provider | Recognized names |
| --- | --- | --- |
| Analytics | Google Analytics | `_ga`, `_ga_*`, `_gid`, `_gat`, `_gat_*`, `_gac_*` |
| Analytics | Microsoft Clarity | `_clck`, `_clsk` |
| Marketing | Google Ads | `_gcl_*` |
| Marketing | Meta Pixel | `_fbp`, `_fbc` |

The allowlist excludes PrestaShop session, cart and consent cookies. Cleanup
covers visible cookies on the current host and accessible parent domains at
the root and current path prefixes. Shared domain cookies can affect sibling
shops. JavaScript cannot remove HttpOnly cookies, inaccessible paths or
cookies on other origins. Independent scripts can recreate cookies. Test
custom cookie prefixes and integrations separately.

## Matomo integration

Use Tec Matomo 1.3.2 and select **Art Cookie Choices Pro** as its consent
manager. Enable tracking in Tec Matomo. In Cookiechoices, open Advanced settings
and choose **Matomo tracking mode** separately from Google Consent Mode.
The selector appears when a compatible Tec Matomo module is active.

- **Basic** waits for Analytics consent before loading the tracker. Refusal
  stops new measurements. Cart and purchase events skipped while denied are
  not replayed.
- **Advanced** is the default for this integration. Measurements start
  immediately. Cookies are enabled only with Analytics consent.
- **Cookieless** measures without tracker cookies even after acceptance.

Performance alone never grants Analytics. Only the current consent version is
used. Matomo also works when Google Consent Mode is off. The Matomo cleanup
switch targets accessible standard `_pk_id.*`, `_pk_ses.*`, `_pk_ref.*`,
`_pk_cvar.*`, `_pk_hsr.*`, `_pk_testcookie`, `mtm_consent` and
`mtm_cookie_consent` cookies, preserving opt-out markers. It controls additional
browser cleanup only. Matomo can also delete its own cookies when disabled.
Cookies shared by several Matomo sites on the same domain may be affected.

## Consent Mode Mapping

Google Consent Mode v2 signals are updated after user choices:

- Advertising cookies: `ad_storage`, `ad_user_data`, `ad_personalization`
- Analytics cookies: `analytics_storage`
- Performance cookies: no Google storage permission
- Functional cookies: `functionality_storage`, `personalization_storage`
- Necessary cookies: `security_storage`

Microsoft UET `ad_storage` is mapped to the advertising category.

For Google Tag Assistant validation, keep Art Cookie Choices Pro before any
GA4, Google Tag Manager, Google Ads or Conversion Linker module in the
PrestaShop `displayHeader` hook order. The module sets Consent Mode
defaults in the header, and Google requires those defaults to run before any tag
reads consent state.

## FAQ

### Why is the banner missing even though its stylesheet loads?

In rare cases, a third-party theme or a custom footer built with a page builder such as Creative Elements omits the standard PrestaShop `displayFooter` hook. The module can still load its stylesheet through `displayHeader`. A hook listed under **Design > Positions** only produces visible content when the page layout includes its output.

Open the shop in a fresh private session. If the page source contains `artcookiechoicespro.css` but both `cookiechoices-consentmode.js` and `cookieChoices.showBanner` are missing, check the footer layout. If both scripts are present, check the browser console for JavaScript errors before changing the hook.

1. For an existing installation, run the standard module upgrade to 1.8.2 or later to register `displayBeforeBodyClosingTag`. No reset or manual code changes are required.
2. In **Advanced settings**, enable **Custom theme compatibility (experimental)** and save.
3. Clear the PrestaShop, page builder and full-page caches. Test the home, product and checkout pages in fresh private sessions. Check that the banner appears once and that saved choices persist.

The option is off by default. It moves only the banner to `displayBeforeBodyClosingTag`. Check that your layout includes this hook and that visitors can still reopen their preferences, as the withdrawal link keeps its configured footer position. If the theme omits both hooks, ask the theme provider to restore one. Disable the option to return to `displayFooter`.

## Release Notes

Version `1.8.3` fixes saving disabled switches on PrestaShop 1.7.8.x / 8.x / 9.x. If you previously received a validation error, reopen **Advanced settings**, set **Custom theme compatibility (experimental)** to **No** and save again. No module reset is required.

Version `1.8.2` adds experimental support for custom footers on PrestaShop 1.7.8.x / 8.x / 9.x. Run the module upgrade to register the optional hook. See the FAQ above before enabling it.

Version `1.8.0` adds five layouts alongside the classic banner and an interactive preview in Advanced settings. Existing shops retain the classic layout until you select another one. Clear the PrestaShop cache after upgrading and check any theme overrides of the banner templates.

Version `1.7.1` adds Tec Theme font reuse and fixes saving disabled switches and restoring the video player after consent.

Version `1.7.0` adds independent consent for embedded media and external fonts,
local Google Fonts caching, configurable GA4 and Matomo tracking, and selective
cookie cleanup. Tracking controls are now in Advanced settings. Run the native
module upgrade to register the output hook and clear page and asset caches.
Review the [changelog](CHANGELOG.md) for all changes.

## Support

- GitHub issues: https://github.com/ArteInfoRM/artcokiechoicespro/issues
- Website: https://www.tecnoacquisti.com/

## License

See the included `LICENSE` file.
