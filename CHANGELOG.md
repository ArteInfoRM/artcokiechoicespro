# Changelog
All notable changes to this project are documented below.

---

## [1.8.4] - 2027-01-01

- Add an optional read-only MCP tool for the current shop's consent categories, media blocking settings and font modes.
- Restore deferred external frames after page parsing when the visitor has already granted media consent.

Supported versions are PrestaShop 1.7.8.x / 8.x / 9.x.

After upgrading, clear the Smarty and page caches. To use the optional MCP tool on PrestaShop 8.2.x / 9.x with PHP 8.1 or later, refresh module discovery in the official MCP Server and enable the tool for authorized readers.

## [1.8.3] - 2026-12-31

- Fix saving **Custom theme compatibility (experimental)** when set to **No**. Shops can switch back to the standard footer without a validation error.
- Use explicit 0 and 1 values for banner, consent and tracking switches so the settings form submits both choices consistently.
- Add regression tests for rendered switch values, saving and reloading settings, and rejecting malformed input.

Supported versions are PrestaShop 1.7.8.x / 8.x / 9.x.

## [1.8.2] - 2026-12-30

- Add an optional experimental setting in Advanced settings for themes and page builders that omit `displayFooter`. The banner can use `displayBeforeBodyClosingTag` once per page. Existing shops keep the standard footer by default.
- Document how to diagnose a missing banner and check the withdrawal link after switching hooks.

Supported versions are PrestaShop 1.7.8.x / 8.x / 9.x.

## [1.8.1] - 2026-12-30

- Show the same fallback colors in the settings form and the live banner when saved color values are missing or invalid.
- Use “Accept all” and “Reject all” in six languages on new installations. Existing shops keep their saved labels.
- Explain how visitors can accept all categories, reject optional cookies or save a selection.

Supported versions are PrestaShop 1.7.8.x / 8.x / 9.x.

## [1.8.0] - 2026-12-13

- Add compact, accordion and floating card layouts, plus bottom-left and bottom-right positions.
- Preview all six layouts in desktop and mobile views before saving. Preview choices do not update consent or send consent logs.
- Add checkbox and switch layouts under Advanced. Apply the configured colours, position and shadow to every layout. Keep the classic layout as the default.
- Shorten default category names, keep Other cookies last and give necessary cookies their own row in the checkbox layout.
- Display entity-encoded apostrophes correctly in the policy link and other banner labels.

## [1.7.1] - 2026-12-12

- Show Tec Theme font availability per shop and reuse matching local variants with a complete fallback.
- Restore the ArtFastYouTube play button after media consent without a page reload.
- Fix saving Preventive blocking settings when one or more switches are off.

## [1.7.0] - 2026-12-12

- Align seven translation catalogs, localize export actions and provide Polish banner defaults. Preserve existing shop texts.
- Preserve literal plus signs and percent sequences when saving translated banner text.
- Move Google Consent Mode, GA4 measurement ID, Matomo mode and cookie cleanup controls to Advanced settings.
- Add independent external font consent and per-provider controls for Google Fonts, Material Icons, Font Awesome CDN and Adobe Fonts. Support server-side Google Fonts caching with WOFF2 and license checks.
- Add per-service iframe blocking, multilingual placeholders and independent external media consent.
- Add independent Matomo modes and optional cookie cleanup for Tec Matomo 1.3.2.
- Add opt-in Basic loading for standalone GA4 and Free GA4 1.1.2. Keep Advanced as the default.
- Remove accessible tracking cookies by category and provider on refusal or withdrawal.
- Separate Performance from Analytics consent, restore saved choices on reopening and discard edits on Cancel.
- Record an explicit refusal on direct withdrawal and correct the documentation and translations.

## [1.6.5] - 2026-11-07
### Fixed
- Place the cookie policy link on its own row and stack consent buttons at full width on mobile screens. Keep long banners scrollable within the viewport for top, bottom and center positions.

### Packaging
- Include generated HTML documentation and protect templates and runtime XML files through the module-root Apache rules. Exclude the development marker and internal integration notes from the installable archive.

## [1.6.4] - 2026-06-21
### Added
- Added a configurable consent version to request consent again when purposes, providers, or policy terms change.
- Added an optional lightweight server-side consent log with anonymized IP, hashed technical identifiers, consent action and consent version.
- Added configurable consent log retention with automatic cleanup.
- Added Back Office consent log export in CSV, JSON and XML formats.
- Added an automatic consent version counter enabled by default.
- Added guest ID storage to the server-side consent log.
- Added focus management, keyboard support, and ARIA improvements to the cookie preferences modal.

### Changed
- Reduced consent preference cookie lifetime to six months.
- Added SameSite=Lax and Secure-on-HTTPS attributes to technical consent cookies.
- Moved consent log settings and export into a dedicated Consent log tab.
- Removed the consent version filter from the export form because the value is included in exported rows.
- Removed the legacy bundled jQuery loader and configuration option.

### Fixed
- Fixed cookie preference category labels and descriptions staying in English on localized front-office pages after installation.

## [1.6.3] - 2026-06-09
### Changed
- Lowered the minimum declared PrestaShop compatibility from 1.7.8.0 to 1.7.0.0.
- Updated compatibility documentation to include all PrestaShop 1.7.x versions.

## [1.6.2] - 2026-06-09
### Added
- Added an upgrade script to ensure the module is registered on the `displayHeader` hook for early Consent Mode defaults.
- Added documentation about keeping the module before GA4, Google Tag Manager, Google Ads and Conversion Linker modules in the `displayHeader` hook order.

### Changed
- Enabled Consent Mode by default on new module installations.
- Moved Consent Mode default initialization to the header so it runs before Google tags read consent state.

## [1.6.1] - 2026-06-09
### Added
- Added the cookie preferences link to the customer account page.
- Added SEO protection to hide the cookie banner from configured crawler user agents.
- Added localized default cookie notice text for English, Italian, Spanish, French and German.
- Added localized default cookie link and button labels for English, Italian, Spanish, French and German.
- Completed module translation keys for Italian, Spanish, French, German, British English and Polish based on the updated English source.
- Added a curated default crawler list for Google, Bing/Microsoft, DuckDuckGo, Yandex, Apple and social preview bots.
- Fixed crawler list storage to preserve real line breaks across PrestaShop versions.
- Updated the README with the current module behavior and setup notes.
- Fixed additional PrestaShop Validator warnings for license headers, array syntax, upgrade compatibility and template escaping.
- Documented trusted Back Office HelperForm markup where `nofilter` is required to preserve generated form HTML.

## [1.6.0] – 2026-06-07
### Added
- Added banner `center` position in addition to `top` and `bottom`.
- Added configurable cookie categories: functional, analytics, performance, advertising and other cookies.
- Added a front-office preferences panel with customizable button labels.

### Improved
- Improved Google Consent Mode v2 mapping with granular consent keys for advertising, analytics, functionality, personalization and security storage.
- Improved Microsoft UET Consent Mode support by mapping advertising consent to `ad_storage`.
- Kept backward compatibility with the existing `displayCookieConsent` cookie while adding granular preference storage.

## [1.5.5] – 2025-02-08
### Added
- New disallow page with user feedback message and automatic redirect to the homepage.
- Added redirect button for improved UX when resetting cookie preferences.
- Added dedicated template `disallow-17.tpl` for consent-reset handling.
- Added new translations: **ES**, **FR**, **DE**, **PL**.
- Updated translations: **IT** and **EN**.

### Improved
- Refactored disallow controller for full compatibility with **PrestaShop 1.7, 8, and 9**.
- Removed obsolete configuration option `ARTCOKIECHOICESPRO_DISABLE` and legacy unused code.
- Improved JavaScript event handling for Accept, Reject and Close actions in both Standard Mode and Consent Mode v2.
- Enhanced DOM injection logic for better compatibility across themes and demo environments.
- Improved separation between controller logic and templates.

### Fixed
- Fixed missing click event bindings causing Accept/Reject buttons to fail on some installations.
- Fixed empty output on consent-reset page due to missing template rendering.
- Fixed multiple PrestaShop Validator warnings (Context usage, nofilter removal, escaping rules).

---

## [1.5.4] – 2025-01-02
### Added
- Full compatibility with **PrestaShop 9**.
- Integration of **Google Consent Mode v2**.
- Integration of **Microsoft UET Consent Mode**.

### Improved
- Complete removal of any auto-accept behavior.
- Better compliance with Italian Garante Privacy requirements.
- Updated consent logic for modern tracking platforms.

---

## [1.5.3] – 2023-XX-XX
### Added
- Compatibility with **PrestaShop 8**.

---

## [1.5.0] – 2022-12-09
### Added
- Updated to comply with the Italian Data Protection Authority (Garante Privacy).
- Added **Reject** button.
- Added **Close (X)** button that assigns `displayCookieConsent = 'n'`.
- Added dedicated controller allowing users to **change cookie preferences** at any time.
- Improved consent handling logic.

---

## [1.0.0] – Initial Release
- First public release of Art Cookie Choices Pro.
