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

<script>
{literal}
(function (window, document, config) {
  'use strict';

  if (!config || window.artCookieTracking) {
    return;
  }

{/literal}
{include file='module:artcokiechoicespro/views/templates/hook/media.tpl'}
{include file='module:artcokiechoicespro/views/templates/hook/fonts.tpl'}
{literal}
  var fonts = Object.keys(config.fonts).length ? createFontManager(config.fonts) : null;
  if (Object.keys(config.media.rules).length) window.artCookieMedia = createMediaManager(config.media);
  if (fonts || window.artCookieMedia) protectInsertedContent(window.artCookieMedia, fonts);
  var categories = config.categories;
  var basic = config.basic === 1;
  var enabled = config.mode === 1;
  var id = config.measurement;
  var loaded = false;
  var previous = '';
  var allowed = false;
  var analytics = false;
  var listeners = [];
  var rules = [
    ['ga', 'analytics', /^_(?:ga(?:_[A-Za-z0-9_-]+)?|gid|gat(?:_[A-Za-z0-9_-]+)?|gac_[A-Za-z0-9_-]+)$/],
    ['clarity', 'analytics', /^_cl(?:ck|sk)$/],
    ['ads', 'marketing', /^_gcl_[A-Za-z0-9_-]+$/],
    ['meta', 'marketing', /^_fb[pc]$/],
    ['matomo', 'analytics', /^(?:_pk_(?:id|ses|ref|cvar|hsr|testcookie)(?:[.][A-Za-z0-9_-]+)*|mtm_(?:cookie_)?consent)$/]
  ];

  function read(name) {
    var match = document.cookie.match(new RegExp('(?:^|;\\s*)' + name + '=([^;]+)'));
    return match ? decodeURIComponent(match[1]) : null;
  }

  function stored() {
    try {
      if (read('displayCookieConsent') === 'y' && read('displayCookieConsentVersion') === config.version) {
        return JSON.parse(read('displayCookieConsentPreferences')) || {};
      }
    } catch (error) {
      return {};
    }
    return {};
  }

  function expire(name) {
    var domains = [''];
    var labels = window.location.hostname.split('.');
    var paths = ['/'];
    var path = '';
    var segments = window.location.pathname.split('/').slice(1);
    var secure = window.location.protocol === 'https:' ? '; Secure' : '';
    var prefix = name + '=; Max-Age=0; Expires=Thu, 01 Jan 1970 00:00:00 GMT' + secure;

    while (labels.length > 1) {
      domains.push('; Domain=' + labels.join('.'));
      labels.shift();
    }
    for (var i = 0; i < segments.length && i < 32; i++) {
      if (segments[i].indexOf(';') !== -1) {
        break;
      }
      path += '/' + segments[i];
      if (path !== '/') {
        paths.push(path, path + '/');
      }
    }
    for (var p = 0; p < paths.length; p++) {
      for (var d = 0; d < domains.length; d++) {
        document.cookie = prefix + '; Path=' + paths[p] + domains[d];
      }
      if (!document.cookie.split(';').some(function (pair) {
        return pair.split('=')[0].trim() === name;
      })) {
        break;
      }
    }
  }

  function clean(grants) {
    try {
      document.cookie.split(';').forEach(function (pair) {
        var name = pair.split('=')[0].trim();
        rules.forEach(function (rule) {
          var noCookies = rule[0] === 'matomo' && config.matomoMode === 'cookieless';
          if (config[rule[0]] === 1 && (noCookies || !grants[rule[1]]) && rule[2].test(name)) {
            expire(name);
          }
        });
      });
    } catch (error) {
      // Storage may be unavailable in a sandboxed browser.
    }
  }

  function queue() {
    window.dataLayer.push(arguments);
  }

  function apply(preferences, action) {
    var signature = JSON.stringify(preferences);
    if (action === 'refresh' && signature === previous) {
      return;
    }
    previous = signature;
    if (action === 'refresh') {
      action = 'update';
    }
    var grants = {};
    var google = {
      ad_storage: 'denied',
      ad_user_data: 'denied',
      ad_personalization: 'denied',
      analytics_storage: 'denied',
      personalization_storage: 'denied',
      functionality_storage: 'denied',
      security_storage: 'granted'
    };
    var microsoft = { ad_storage: 'denied' };
    categories.forEach(function (category) {
      var grant = category.required || preferences[category.key] === true;
      grants[category.key] = grant;
      var state = grant ? 'granted' : 'denied';
      category.google.forEach(function (key) { google[key] = state; });
      category.microsoft.forEach(function (key) { microsoft[key] = state; });
    });
    if (fonts) fonts.update(!!grants.fonts);
    if (window.artCookieMedia) window.artCookieMedia.update(!!grants.media);
    var changed = analytics !== !!grants.analytics;
    analytics = !!grants.analytics;
    allowed = analytics && !!id;
    if (basic && id) {
      window['ga-disable-' + id] = !allowed;
    }
    if (changed) {
      listeners.forEach(function (listener) {
        try {
          listener(analytics);
        } catch (error) {
          // A tracker failure must not block other consent changes.
        }
      });
    }
    clean(grants);
    if (!enabled) {
      return;
    }
    window.dataLayer = window.dataLayer || [];
    window.uetq = window.uetq || [];
    window.uetq.push('consent', action, microsoft);
    if (basic && !allowed && !loaded) {
      return;
    }
    window.gtag = window.gtag || queue;
    window.gtag('consent', basic && !loaded ? 'default' : action, google);
    if (basic && allowed && !loaded) {
      loaded = true;
      window.gtag('js', new Date());
      window.gtag('config', id);
      var tag = document.createElement('script');
      tag.async = true;
      tag.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(id);
      document.head.appendChild(tag);
    }
  }

  window.artCookieTracking = {
    subscribeMatomo: function (listener) {
      if (!config.matomoMode || typeof listener !== 'function') {
        return;
      }
      function notify(granted) {
        listener(config.matomoMode, granted, config.matomo === 1);
      }
      listeners.push(notify);
      notify(analytics);
    },
    canMeasure: function () { return !basic || allowed; },
    update: function (preferences) { apply(preferences, 'update'); }
  };
  apply(stored(), 'default');
  window.addEventListener('pageshow', function (event) {
    if (event.persisted) {
      apply(stored(), 'refresh');
    }
  });
  document.addEventListener('visibilitychange', function () {
    if (!document.hidden) {
      apply(stored(), 'refresh');
    }
  });
}(window, document, JSON.parse(window.atob('{/literal}{$art_tracking|escape:'javascript':'UTF-8'}{literal}'))));
{/literal}
</script>
