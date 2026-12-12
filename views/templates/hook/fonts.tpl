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
  function createFontManager(modes) {
    var allowed = false;
    var proto = HTMLLinkElement.prototype;
    var descriptor = Object.getOwnPropertyDescriptor(proto, 'href');
    var set = proto.setAttribute;
    var styles = new WeakMap();

    function mode(value) {
      if (!value) return '';
      try {
        var url = new URL(value, document.baseURI);
        if (!/^https?:$/.test(url.protocol)) return '';
        var host = url.hostname.replace(/\.$/, '');
        if (/^fonts\.(googleapis|gstatic)\.com$/.test(host)) {
          if (url.pathname === '/' && modes.MATERIAL && !modes.GOOGLE) return 'local';
          return /material(?:[+ ]|%20)*(icons|symbols)/i.test(url.href) ? modes.MATERIAL : modes.GOOGLE;
        }
        if (/^(use\.typekit\.(net|com)|p\.typekit\.net)$/.test(host)) return modes.ADOBE;
        if (/^(use|kit|ka-f|kit-pro)\.fontawesome\.com$/.test(host)
            || (/^(maxcdn\.bootstrapcdn\.com|cdnjs\.cloudflare\.com|cdn\.jsdelivr\.net)$/.test(host)
              && /font-?awesome|fortawesome/i.test(url.pathname))) return modes.AWESOME;
      } catch (error) {
        return '';
      }
      return '';
    }

    function defer(link, value) {
      var policy = mode(value);
      if (policy !== 'local' && !(policy === 'block' && !allowed)) {
        link.removeAttribute('data-acc-font');
        return false;
      }
      if (policy === 'block') set.call(link, 'data-acc-font', value);
      else link.removeAttribute('data-acc-font');
      link.removeAttribute('href');
      return true;
    }

    function style(node) {
      var current = node.textContent;
      var record = styles.get(node);
      var original = record && record.last === current ? record.original : current;
      var css = original.replace(/data:text\/css,#acc-font-([A-Za-z0-9+/=]+)/g, function (token, encoded) {
        if (!allowed || encoded === 'local') return token;
        try {
          var url = window.atob(encoded);
          if (/^(?:https?:)?\/\/[^\s"'()<>\\]+$/i.test(url) && mode(url) === 'block') return url;
        } catch (error) {
          return token;
        }
        return token;
      });
      css = css.replace(/(\/\*[\s\S]*?\*\/)|((?:@import\s+|url\(\s*)["']?)((?:https?:)?\/\/[^\s"'()<>]+)/gi,
        function (token, comment, prefix, url) {
          var policy = mode(url);
          if (policy === 'local') return prefix + 'data:text/css,#acc-font-local';
          if (policy === 'block' && !allowed) {
            return prefix + 'data:text/css,#acc-font-' + window.btoa(encodeURI(url).replace(/%25/g, '%'));
          }
          return token;
        });
      styles.set(node, {original: original, last: css});
      if (current !== css) node.textContent = css;
    }

    function visit(node) {
      if (node.tagName === 'STYLE') {
        style(node);
      } else if (node.tagName === 'LINK') {
        var url = node.getAttribute('data-acc-font');
        if (allowed && mode(url) === 'block') {
          node.removeAttribute('data-acc-font');
          set.call(node, 'href', url);
        } else if (node.hasAttribute('href') && mode(node.getAttribute('href'))) {
          defer(node, node.getAttribute('href'));
        }
      }
    }

    proto.setAttribute = function (name, value) {
      if (String(name).toLowerCase() !== 'href' || !defer(this, value)) set.call(this, name, value);
    };
    if (descriptor && descriptor.configurable) {
      Object.defineProperty(proto, 'href', {
        configurable: true, enumerable: descriptor.enumerable, get: descriptor.get,
        set: function (value) {
          if (!defer(this, value)) descriptor.set.call(this, value);
        }
      });
    }
    new MutationObserver(function (records) {
      records.forEach(function (record) {
        if (record.target.tagName === 'STYLE') visit(record.target);
        record.addedNodes.forEach(function (node) {
          if (node.nodeType !== 1) return;
          visit(node);
          node.querySelectorAll('link,style').forEach(visit);
        });
      });
    }).observe(document, {subtree: true, childList: true});

    return {
      visit: visit,
      update: function (grant) {
        allowed = grant;
        document.querySelectorAll('link,style').forEach(visit);
      }
    };
  }
{/literal}
