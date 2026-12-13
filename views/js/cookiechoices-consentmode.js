/**
 *  2009-2026 Tecnoacquisti.com
 *
 *  For support feel free to contact us on our website at http://www.arteinformatica.eu
 *
 *  @author    Arte e Informatica <shop@tecnoacquisti.com>
 *  @copyright 2009-2026 Arte e Informatica
 *  @license   One Paid Licence By WebSite Using This Module.
 *             No Rent. No Sell. No Share.
 */

(function (window) {
  "use strict";

  if (!!window.cookieChoices) {
    return window.cookieChoices;
  }

  var document = window.document;
  var supportsTextContent = "textContent" in document.body;

  var cookieChoices = (function () {
    var cookieName = "displayCookieConsent";
    var preferencesCookieName = "displayCookieConsentPreferences";
    var consentVersionCookieName = "displayCookieConsentVersion";
    var cookieConsentId = "cookieChoiceInfo";
    var acceptLinkId = "InformativaAccetto";
    var rejectLinkId = "InformativaReject";
    var customizeLinkId = "InformativaCustomize";
    var cancelPreferencesLinkId = "InformativaCancelPreferences";
    var savePreferencesLinkId = "InformativaSavePreferences";
    var preferencesPanelId = "InformativaPreferences";
    var preferencesModalId = "InformativaPreferencesModal";
    var preferencesOverlayId = "InformativaPreferencesOverlay";
    var closeCookieBlock = "close_cookie_block";
    var currentCategories = [];
    var preview = false;
    var consentLogEnabled = false;
    var consentLogUrl = "";
    var consentLogToken = "";
    var currentConsentVersion = "1";
    var preferencesOpenedAt = 0;
    var lastFocusedElement = null;
    var focusableSelector = [
      "a[href]",
      "button:not([disabled])",
      "input:not([disabled])",
      "select:not([disabled])",
      "textarea:not([disabled])",
      "[tabindex]:not([tabindex=\"-1\"])"
    ].join(",");

    function _setElementText(element, text) {
      if (supportsTextContent) {
        element.textContent = text;
      } else {
        element.innerText = text;
      }
    }

    function _createConsentText(cookieText) {
      var consentText = document.createElement("div");
      _setElementText(consentText, cookieText);
      consentText.id = "InformativaSpan";
      return consentText;
    }

    function _createActionLink(text, id) {
      var link = document.createElement("a");
      _setElementText(link, text);
      link.id = id;
      link.href = "#";
      link.style.marginLeft = "24px";
      return link;
    }

    function _createInformationLink(linkText, linkHref, linkTarget) {
      var infoLink = document.createElement("a");
      _setElementText(infoLink, linkText);
      infoLink.href = linkHref;
      infoLink.id = "InformativaClick";
      infoLink.target = linkTarget;
      infoLink.style.marginLeft = "8px";
      return infoLink;
    }

    function _normalizeCategories(categories) {
      if (!categories || !categories.length) {
        return [];
      }

      return categories;
    }

    function _createPreferencesPanel(categories) {
      var panel = document.createElement("div");
      var preferences = _getEffectivePreferences(categories);
      panel.id = preferencesPanelId;

      for (var i = 0; i < categories.length; i++) {
        var category = categories[i];
        var row = document.createElement("label");
        var input = document.createElement("input");
        var textWrapper = document.createElement("span");
        var title = document.createElement("strong");
        var description = document.createElement("span");

        row.className = "artcookie-category";
        textWrapper.className = "artcookie-category-text";
        input.type = "checkbox";
        input.name = "artcookie_category_" + category.key;
        input.value = category.key;
        input.checked = !!category.required || !!preferences[category.key];
        input.disabled = !!category.required;

        _setElementText(title, category.label || category.key);
        _setElementText(description, category.description || "");

        textWrapper.appendChild(title);
        textWrapper.appendChild(description);
        row.appendChild(input);
        row.appendChild(textWrapper);
        panel.appendChild(row);
      }

      return panel;
    }

    function _createModalActionLink(text, id) {
      var link = _createActionLink(text, id);
      link.className = "artcookie-modal-button";
      return link;
    }

    function _createPreferencesModal(
      acceptAllText,
      rejectAllText,
      acceptSelectionText,
      cancelText,
      titleText,
      categories
    ) {
      var modal = document.createElement("div");
      var dialog = document.createElement("div");
      var header = document.createElement("div");
      var title = document.createElement("p");
      var body = document.createElement("div");
      var footer = document.createElement("div");
      var footerLeft = document.createElement("div");
      var footerRight = document.createElement("div");
      var cancelLink = _createModalActionLink(cancelText, cancelPreferencesLinkId);
      var rejectLink = _createModalActionLink(rejectAllText, rejectLinkId);
      var saveLink = _createModalActionLink(acceptSelectionText, savePreferencesLinkId);
      var acceptLink = _createModalActionLink(acceptAllText, acceptLinkId);

      modal.id = preferencesModalId;
      modal.className = "artcookie-preferences-modal";
      modal.setAttribute("aria-hidden", "true");

      dialog.className = "artcookie-preferences-dialog";
      dialog.setAttribute("role", "dialog");
      dialog.setAttribute("aria-modal", "true");
      dialog.setAttribute("aria-labelledby", "InformativaPreferencesTitle");
      dialog.setAttribute("tabindex", "-1");

      header.className = "artcookie-preferences-header";
      title.id = "InformativaPreferencesTitle";
      title.className = "artcookie-preferences-title";
      _setElementText(title, titleText);

      body.className = "artcookie-preferences-body";
      body.appendChild(_createPreferencesPanel(categories));

      footer.className = "artcookie-preferences-footer";
      footerLeft.className = "artcookie-preferences-footer-left";
      footerRight.className = "artcookie-preferences-footer-right";

      rejectLink.className += " artcookie-reject-button";
      saveLink.className += " artcookie-save-button";
      acceptLink.className += " artcookie-accept-button";

      footerLeft.appendChild(cancelLink);
      footerRight.appendChild(rejectLink);
      footerRight.appendChild(saveLink);
      footerRight.appendChild(acceptLink);
      footer.appendChild(footerLeft);
      footer.appendChild(footerRight);

      header.appendChild(title);
      dialog.appendChild(header);
      dialog.appendChild(body);
      dialog.appendChild(footer);
      modal.appendChild(dialog);

      return modal;
    }

    function _createPreferencesOverlay() {
      var overlay = document.createElement("div");
      overlay.id = preferencesOverlayId;
      overlay.className = "artcookie-preferences-overlay";
      overlay.setAttribute("aria-hidden", "true");
      return overlay;
    }

    function _createHeaderElement(
      cookieText,
      acceptText,
      linkText,
      linkHref,
      linkTarget,
      rejectText,
      customizeText,
      categories
    ) {
      var cookieConsentElement = document.createElement("div");
      var closeButtonContainer = document.createElement("span");
      var closeButtonIcon = document.createElement("i");

      cookieConsentElement.id = cookieConsentId;
      closeButtonContainer.id = closeCookieBlock;
      closeButtonContainer.style.cssText = "float: right;cursor: pointer;";
      closeButtonContainer.setAttribute("role", "button");
      closeButtonContainer.setAttribute("tabindex", "0");
      closeButtonContainer.setAttribute("aria-label", rejectText || "Reject optional cookies and close");
      closeButtonIcon.style.fontStyle = "normal";
      closeButtonIcon.setAttribute("aria-hidden", "true");
      closeButtonIcon.textContent = "\u00d7";

      closeButtonContainer.appendChild(closeButtonIcon);
      cookieConsentElement.appendChild(closeButtonContainer);
      cookieConsentElement.appendChild(_createConsentText(cookieText));

      if (!!linkText && !!linkHref) {
        cookieConsentElement.appendChild(
          _createInformationLink(linkText, linkHref, linkTarget)
        );
      }

      if (categories.length > 1) {
        cookieConsentElement.appendChild(
          _createActionLink(customizeText, customizeLinkId)
        );
      }

      cookieConsentElement.appendChild(_createActionLink(rejectText, rejectLinkId));
      cookieConsentElement.appendChild(_createActionLink(acceptText, acceptLinkId));

      return cookieConsentElement;
    }

    function _createBannerOptions(categories, style) {
      var options = document.createElement('div');
      var preferences = _getEffectivePreferences(categories);
      var fragment = document.createDocumentFragment();
      options.className = 'acc-options';

      categories.forEach(function (category) {
        var label = document.createElement('label');
        var input = document.createElement('input');
        var caption = document.createElement('span');
        input.type = 'checkbox';
        input.value = category.key;
        input.checked = !!category.required || !!preferences[category.key];
        input.disabled = !!category.required;
        if (category.required) {
          label.className = 'acc-required';
        }
        if (style === 3 || style === 5) {
          input.setAttribute('role', 'switch');
        }
        _setElementText(caption, category.label || category.key);
        if (style === 5) {
          var row = document.createElement('div');
          var details = document.createElement('details');
          var summary = document.createElement('summary');
          var description = document.createElement('p');
          row.className = 'acc-category';
          summary.appendChild(caption);
          _setElementText(description, category.description || '');
          details.appendChild(summary);
          details.appendChild(description);
          input.setAttribute('aria-label', category.label || category.key);
          row.appendChild(details);
          row.appendChild(input);
          options.appendChild(row);
          return;
        }
        label.appendChild(input);
        label.appendChild(caption);
        if (style === 2 && category.required) {
          fragment.appendChild(label);
        } else {
          options.appendChild(label);
        }
      });

      fragment.appendChild(options);
      return fragment;
    }

    function _applyAppearance(element, layout) {
      if (!element || !layout || !layout.colours) return;
      var colours = layout.colours;
      var style = element.style;
      style.setProperty('--acc-background', colours.BANNER);
      style.setProperty('--acc-text', colours.TEXT);
      style.setProperty('--acc-accent', colours.BUTTON);
      style.setProperty('--acc-button-text', colours.BTEXT);
      style.setProperty('--acc-shadow', layout.shadow ? '0 0 6px ' + colours.SHADOW : 'none');
    }

    function _applyBannerLayout(banner, layout, categories) {
      _applyAppearance(banner, layout);
      banner.setAttribute('data-position', (layout && layout.position) || 'bottom');
      if (!layout || [2, 3, 4, 5, 6].indexOf(layout.style) === -1) {
        return;
      }

      var notice = banner.querySelector('#InformativaSpan');
      var policy = banner.querySelector('#InformativaClick');
      var customize = banner.querySelector('#' + customizeLinkId);
      var actions = document.createElement('div');
      var decisions = document.createElement('div');
      banner.className = 'acc-banner acc-style-' + layout.style;
      if ([2, 5, 6].indexOf(layout.style) !== -1) {
        var title = document.createElement('div');
        title.className = 'acc-title';
        _setElementText(title, layout.title);
        banner.insertBefore(title, notice);
      }
      if (policy) {
        notice.appendChild(document.createTextNode(' '));
        notice.appendChild(policy);
      }

      actions.className = 'acc-actions';
      decisions.className = 'acc-decisions';
      if (customize && layout.style !== 5) {
        actions.appendChild(customize);
      }
      if (customize && [2, 3, 5].indexOf(layout.style) !== -1) {
        var save = document.createElement('button');
        save.type = 'button';
        save.className = 'acc-save';
        save.hidden = layout.style !== 5;
        if (layout.style === 5) banner.removeChild(customize);
        _setElementText(save, layout.save);
        banner.appendChild(_createBannerOptions(categories, layout.style));
        actions.appendChild(save);
      }
      decisions.appendChild(banner.querySelector('#' + rejectLinkId));
      decisions.appendChild(banner.querySelector('#' + acceptLinkId));
      if (layout.style === 6) {
        actions.insertBefore(decisions, actions.firstChild);
      } else {
        actions.appendChild(decisions);
      }
      banner.appendChild(actions);
    }

    function _removePreferencesModal() {
      var modal = document.getElementById(preferencesModalId);
      var overlay = document.getElementById(preferencesOverlayId);

      if (modal != null) {
        modal.parentNode.removeChild(modal);
      }

      if (overlay != null) {
        overlay.parentNode.removeChild(overlay);
      }
    }

    function _ensurePreferencesModal(
      acceptAllText,
      rejectAllText,
      acceptSelectionText,
      cancelText,
      titleText,
      categories
    ) {
      _removePreferencesModal();

      var fragment = document.createDocumentFragment();
      fragment.appendChild(_createPreferencesOverlay());
      fragment.appendChild(
        _createPreferencesModal(
          acceptAllText,
          rejectAllText,
          acceptSelectionText,
          cancelText,
          titleText,
          categories
        )
      );
      document.body.appendChild(fragment.cloneNode(true));
    }

    function _removeCookieConsent() {
      var cookieChoiceElement = document.getElementById(cookieConsentId);
      if (cookieChoiceElement != null) {
        cookieChoiceElement.parentNode.removeChild(cookieChoiceElement);
      }
    }

    function _closePreferencesModal() {
      var modal = document.getElementById(preferencesModalId);
      var overlay = document.getElementById(preferencesOverlayId);

      if (modal) {
        modal.setAttribute("aria-hidden", "true");
      }

      if (overlay) {
        overlay.setAttribute("aria-hidden", "true");
      }

      if (
        lastFocusedElement &&
        document.body.contains(lastFocusedElement) &&
        typeof lastFocusedElement.focus === "function"
      ) {
        lastFocusedElement.focus();
      }
    }

    function _openPreferencesModal() {
      var modal = document.getElementById(preferencesModalId);
      var overlay = document.getElementById(preferencesOverlayId);
      var dialog;
      var focusableElements;

      if (!modal || !overlay) {
        return false;
      }

      var options = document.querySelector('#' + cookieConsentId + ' .acc-options');
      var preferences = options
        ? _getPreferencesFromInputs(currentCategories, options)
        : _getEffectivePreferences(currentCategories);
      var inputs = modal.querySelectorAll('input[type="checkbox"]');
      for (var i = 0; i < inputs.length; i++) {
        inputs[i].checked = inputs[i].disabled || preferences[inputs[i].value] === true;
      }
      lastFocusedElement = document.activeElement;
      modal.setAttribute("aria-hidden", "false");
      overlay.setAttribute("aria-hidden", "false");
      preferencesOpenedAt = new Date().getTime();
      dialog = modal.querySelector(".artcookie-preferences-dialog");
      focusableElements = modal.querySelectorAll(focusableSelector);

      if (focusableElements.length > 0) {
        focusableElements[0].focus();
      } else if (dialog && typeof dialog.focus === "function") {
        dialog.focus();
      }

      return true;
    }

    function _getCookieValue(name) {
      if (preview) return null;
      try {
        var match = document.cookie.match(new RegExp("(?:^|;\\s*)" + name + "=([^;]+)"));
        return match ? decodeURIComponent(match[1]) : null;
      } catch (error) {
        return null;
      }
    }

    function _getStoredPreference() {
      return _getCookieValue(cookieName);
    }

    function _getStoredPreferences() {
      var value = _getCookieValue(preferencesCookieName);

      if (!value) {
        return null;
      }

      try {
        return JSON.parse(value);
      } catch (e) {
        return null;
      }
    }

    function _getStoredConsentVersion() {
      return _getCookieValue(consentVersionCookieName);
    }

    function _isCurrentConsentVersion() {
      return _getStoredConsentVersion() === currentConsentVersion;
    }

    function _shouldDisplayConsent() {
      return !_isCurrentConsentVersion() || !/^[yn]$/.test(_getStoredPreference()) || !_getStoredPreferences();
    }

    function _buildPreferenceMap(categories, accepted) {
      var preferences = {};

      for (var i = 0; i < categories.length; i++) {
        preferences[categories[i].key] = !!categories[i].required || !!accepted;
      }

      return preferences;
    }

    function _getPreferencesFromInputs(categories, container) {
      var preferences = _buildPreferenceMap(categories, false);
      var inputs = container.querySelectorAll('input[type="checkbox"]');
      for (var i = 0; i < inputs.length; i++) {
        var key = inputs[i].value;
        if (Object.prototype.hasOwnProperty.call(preferences, key)) {
          preferences[key] = preferences[key] || inputs[i].checked;
        }
      }

      return preferences;
    }

    function _getEffectivePreferences(categories) {
      var storedPreferences = _getStoredPreferences();
      var storedPreference = _getStoredPreference();

      var values = _buildPreferenceMap(categories, false);
      if (storedPreference === "y" && storedPreferences && _isCurrentConsentVersion()) {
        for (var i = 0; i < categories.length; i++) {
          var key = categories[i].key;
          values[key] = !!categories[i].required || storedPreferences[key] === true;
        }
      }

      return values;
    }

    function _applyConsent(preferences) {
      if (window.artCookieTracking) {
        window.artCookieTracking.update(preferences);
      }
    }

    function _writeCookie(name, value) {
      var expiryDate = new Date();
      var attributes = "; path=/; SameSite=Lax";

      expiryDate.setMonth(expiryDate.getMonth() + 6);

      if (window.location && window.location.protocol === "https:") {
        attributes += "; Secure";
      }

      document.cookie =
        name +
        "=" +
        encodeURIComponent(value) +
        "; expires=" +
        expiryDate.toUTCString() +
        attributes;
    }

    function _sendConsentLog(preferences, action) {
      var request;
      var params;

      if (!consentLogEnabled || !consentLogUrl) {
        return;
      }

      try {
        request = new XMLHttpRequest();
        params = [
          "token=" + encodeURIComponent(consentLogToken),
          "action=" + encodeURIComponent(action),
          "consent_version=" + encodeURIComponent(currentConsentVersion),
          "preferences=" + encodeURIComponent(JSON.stringify(preferences))
        ].join("&");

        request.open("POST", consentLogUrl, true);
        request.setRequestHeader("Content-Type", "application/x-www-form-urlencoded; charset=UTF-8");
        request.send(params);
      } catch (e) {
        return;
      }
    }

    function _savePreferences(preferences, action) {
      if (preview) return;
      var accepted = false;

      for (var key in preferences) {
        if (Object.prototype.hasOwnProperty.call(preferences, key) && key !== "necessary") {
          accepted = accepted || !!preferences[key];
        }
      }

      try {
        _writeCookie(cookieName, accepted ? "y" : "n");
        _writeCookie(preferencesCookieName, JSON.stringify(preferences));
        _writeCookie(consentVersionCookieName, currentConsentVersion);
      } catch (error) {
        // A storage restriction must not prevent withdrawal on this page.
      }
      _applyConsent(preferences);
      _sendConsentLog(preferences, action || "save_selection");
    }

    function _saveUserPreference(preference) {
      _savePreferences(
        _buildPreferenceMap(currentCategories, preference === "y"),
        preference === "y" ? "accept_all" : "reject_all"
      );
    }

    function _acceptLinkClick() {
      _saveUserPreference("y");
      _removeCookieConsent();
      _closePreferencesModal();
      return false;
    }

    function _rejectLinkClick() {
      _saveUserPreference("n");
      _removeCookieConsent();
      _closePreferencesModal();
      return false;
    }

    function _savePreferencesClick(container) {
      _savePreferences(_getPreferencesFromInputs(currentCategories, container), 'save_selection');
      _removeCookieConsent();
      _closePreferencesModal();
      return false;
    }

    function _showCookieConsent(
      cookieText,
      acceptText,
      linkText,
      linkHref,
      linkTarget,
      rejectText,
      customizeText,
      cancelText,
      rejectAllText,
      acceptSelectionText,
      acceptAllText,
      titleText,
      disallowUrl,
      categories,
      enableConsentMode,
      consentVersion,
      enableConsentLog,
      logUrl,
      logToken,
      layout
    ) {
      preview = !!(layout && layout.preview);
      currentCategories = _normalizeCategories(categories);
      consentLogEnabled = !!enableConsentLog;
      consentLogUrl = logUrl || "";
      consentLogToken = logToken || "";
      currentConsentVersion = consentVersion || "1";

      if (currentCategories.length > 0) {
        _ensurePreferencesModal(
          acceptAllText,
          rejectAllText,
          acceptSelectionText,
          cancelText,
          titleText,
          currentCategories
        );
      }

      _applyAppearance(document.getElementById(preferencesModalId), layout);
      if (_shouldDisplayConsent()) {
        _removeCookieConsent();

        var consentElement = _createHeaderElement(
          cookieText,
          acceptText,
          linkText,
          linkHref,
          linkTarget,
          rejectText,
          customizeText,
          currentCategories
        );
        _applyBannerLayout(consentElement, layout, currentCategories);

        var fragment = document.createDocumentFragment();
        fragment.appendChild(consentElement);
        document.body.appendChild(fragment.cloneNode(true));
      }
    }

    function showCookieConsentBar(
      cookieText,
      acceptText,
      linkText,
      linkHref,
      linkTarget,
      rejectText,
      customizeText,
      cancelText,
      rejectAllText,
      acceptSelectionText,
      acceptAllText,
      titleText,
      disallowUrl,
      categories,
      enableConsentMode,
      consentVersion,
      enableConsentLog,
      logUrl,
      logToken,
      layout
    ) {
      _showCookieConsent(
        cookieText,
        acceptText,
        linkText,
        linkHref,
        linkTarget,
        rejectText,
        customizeText || "Customize",
        cancelText || "Cancel",
        rejectAllText || "Reject all",
        acceptSelectionText || "Accept selection",
        acceptAllText || "Accept all",
        titleText || "Cookie preferences",
        disallowUrl || "#",
        categories || [],
        enableConsentMode,
        consentVersion || "1",
        enableConsentLog,
        logUrl || "",
        logToken || "",
        layout
      );
    }

    function showCookieConsentDialog(
      cookieText,
      acceptText,
      linkText,
      linkHref,
      linkTarget,
      rejectText,
      customizeText,
      cancelText,
      rejectAllText,
      acceptSelectionText,
      acceptAllText,
      titleText,
      disallowUrl,
      categories,
      enableConsentMode,
      consentVersion,
      enableConsentLog,
      logUrl,
      logToken,
      layout
    ) {
      _showCookieConsent(
        cookieText,
        acceptText,
        linkText,
        linkHref,
        linkTarget,
        rejectText,
        customizeText || "Customize",
        cancelText || "Cancel",
        rejectAllText || "Reject all",
        acceptSelectionText || "Accept selection",
        acceptAllText || "Accept all",
        titleText || "Cookie preferences",
        disallowUrl || "#",
        categories || [],
        enableConsentMode,
        consentVersion || "1",
        enableConsentLog,
        logUrl || "",
        logToken || "",
        layout
      );
    }

    function _trapModalFocus(event) {
      var modal = document.getElementById(preferencesModalId);
      var focusableElements;
      var firstElement;
      var lastElement;

      if (
        !modal ||
        modal.getAttribute("aria-hidden") !== "false" ||
        event.key !== "Tab"
      ) {
        return;
      }

      focusableElements = modal.querySelectorAll(focusableSelector);

      if (!focusableElements.length) {
        event.preventDefault();
        return;
      }

      firstElement = focusableElements[0];
      lastElement = focusableElements[focusableElements.length - 1];

      if (event.shiftKey && document.activeElement === firstElement) {
        event.preventDefault();
        lastElement.focus();
      } else if (!event.shiftKey && document.activeElement === lastElement) {
        event.preventDefault();
        firstElement.focus();
      }
    }

    document.addEventListener('change', function (event) {
      var banner = document.getElementById(cookieConsentId);
      if (banner && banner.contains(event.target) && event.target.type === 'checkbox') {
        var save = banner.querySelector('.acc-save');
        if (save && !banner.classList.contains('acc-style-5')) {
          save.hidden = !banner.querySelector('.acc-options input:checked:not(:disabled)');
        }
      }
    });

    document.addEventListener("click", function (event) {
      var target = event.target;

      if (!target) {
        return;
      }

      var banner = document.getElementById(cookieConsentId);
      if (banner && target === banner.querySelector('.acc-save')) {
        event.preventDefault();
        _savePreferencesClick(banner.querySelector('.acc-options'));
        return;
      }

      if (target.id === cancelPreferencesLinkId) {
        event.preventDefault();
        _closePreferencesModal();
        return;
      }

      if (target.id === acceptLinkId) {
        event.preventDefault();
        event.stopPropagation();
        _acceptLinkClick();
        return;
      }

      if (target.id === rejectLinkId) {
        event.preventDefault();
        event.stopPropagation();
        _rejectLinkClick();
        return;
      }

      if (target.id === customizeLinkId) {
        event.preventDefault();
        event.stopPropagation();
        _openPreferencesModal();
        return;
      }

      if (target.id === savePreferencesLinkId) {
        event.preventDefault();
        event.stopPropagation();
        _savePreferencesClick(document.getElementById(preferencesModalId));
        return;
      }

      if (
        target.getAttribute("data-artcookie-preferences") === "1" ||
        (typeof target.closest === "function" &&
          target.closest("[data-artcookie-preferences=\"1\"]"))
      ) {
        if (_openPreferencesModal()) {
          event.preventDefault();
          event.stopPropagation();
        }
        return;
      }

      if (target.id === preferencesOverlayId) {
        event.preventDefault();
        event.stopPropagation();
        if (new Date().getTime() - preferencesOpenedAt < 300) {
          return;
        }
        _closePreferencesModal();
        return;
      }

      if (
        target.id === closeCookieBlock ||
        (typeof target.closest === "function" &&
          target.closest("#" + closeCookieBlock))
      ) {
        event.preventDefault();
        _rejectLinkClick();
      }
    });

    document.addEventListener("keydown", function (event) {
      var target = event.target;

      if (event.key === "Escape") {
        _closePreferencesModal();
        return;
      }

      _trapModalFocus(event);

      if (
        target &&
        (
          target.id === closeCookieBlock ||
          (typeof target.closest === "function" &&
            target.closest("#" + closeCookieBlock))
        ) &&
        (event.key === "Enter" || event.key === " ")
      ) {
        event.preventDefault();
        _rejectLinkClick();
      }
    });

    var exports = {};
    exports.openPreferences = _openPreferencesModal;
    exports.acceptMedia = function () {
      var preferences = _getEffectivePreferences(currentCategories);
      if (!Object.prototype.hasOwnProperty.call(preferences, "media")) return;
      preferences.media = true;
      _savePreferences(preferences, "save_selection");
      _removeCookieConsent();
      _closePreferencesModal();
    };
    exports.showBanner = function (banner) {
      showCookieConsentBar(
        banner.notice, banner.accept, banner.policy, banner.href, banner.target,
        banner.reject, banner.customize, banner.cancel, banner.rejectAll,
        banner.acceptSelection, banner.acceptAll, banner.title, '#', banner.categories,
        banner.consentMode, banner.version, banner.logEnabled, banner.logUrl,
        banner.logToken, banner.layout
      );
    };
    exports.showCookieConsentBar = showCookieConsentBar;
    exports.showCookieConsentDialog = showCookieConsentDialog;
    exports._acceptLinkClick = _acceptLinkClick;
    exports._rejectLinkClick = _rejectLinkClick;

    return exports;
  })();

  window.cookieChoices = cookieChoices;
  return cookieChoices;
})(this);
