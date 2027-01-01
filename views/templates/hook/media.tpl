{*
**
*  2009-2027 Tecnoacquisti.com
*
*  For support feel free to contact us on our website at http://www.arteinformatica.eu
*
*  @author    Arte e Informatica <shop@tecnoacquisti.com>
*  @copyright 2009-2027 Arte e Informatica
*  @license   One Paid Licence By WebSite Using This Module. No Rent. No Sell. No Share.
*
*}

{literal}
  function createMediaManager(settings) {
    var rules = settings.rules;
    var texts = settings.texts;
    var granted = false;
    var selector = 'iframe, .youtube-player[data-id]';
    var sources = ['src', 'data-src', 'data-lazy-src'];
    var framePrototype = HTMLIFrameElement.prototype;
    var nativeSet = framePrototype.setAttribute;
    var src = Object.getOwnPropertyDescriptor(framePrototype, 'src');

    function service(value) {
      if (!value) return '';
      try {
        var url = new URL(value, document.baseURI);
        if (!/^https?:$/.test(url.protocol)) return '';
        var host = url.hostname.replace(/\.$/, '');
        if (Object.prototype.hasOwnProperty.call(rules, host)) return rules[host];
        if (/^\/maps(\/|$)/.test(url.pathname) && rules[host + '/maps']) return rules[host + '/maps'];
        while (host) {
          if (rules['*.' + host]) return rules['*.' + host];
          var dot = host.indexOf('.');
          if (dot === -1) break;
          host = host.slice(dot + 1);
        }
      } catch (error) {
        return '';
      }
      return '';
    }

    function panel(node, name, fast) {
      var box = document.createElement('span');
      box.className = 'acc-media-panel';
      function label(tag, key, action) {
        var element = document.createElement(tag);
        element.textContent = texts[key].split('{service}').join(name);
        if (action) {
          element.type = 'button';
          element.addEventListener('click', function (event) {
            event.stopPropagation();
            if (window.cookieChoices) window.cookieChoices[action]();
          });
        }
        box.appendChild(element);
      }
      label('strong', 'TITLE');
      label('span', 'MESSAGE');
      label('button', 'ACCEPT', 'acceptMedia');
      label('button', 'MANAGE', 'openPreferences');
      if (fast) {
        node.appendChild(box);
      } else {
        var width = Number(node.getAttribute('width'));
        var height = Number(node.getAttribute('height'));
        box.style.aspectRatio = width > 0 && height > 0 ? width + '/' + height : '16/9';
        if (width > 0) box.style.maxWidth = width + 'px';
        node.parentNode.insertBefore(box, node);
      }
      return box;
    }

    function visit(node) {
      if (!node.isConnected) return;
      var fast = node.tagName !== 'IFRAME';
      if (!fast && node.closest('.youtube-player[data-id]')) return;
      var value = node.getAttribute('data-acc-src');
      if (!fast) {
        sources.forEach(function (key) {
          var current = node.getAttribute(key);
          if (service(current)) {
            value = current;
            if (!granted) {
              node.setAttribute('data-acc-src', current);
              node.removeAttribute(key);
            }
          }
        });
      }
      var name = fast ? rules['*.youtube.com'] : service(value);
      var blocked = name && !granted;
      var play = fast && node.querySelector('.afy-play');
      if (play) play.disabled = !!blocked;
      if (blocked) {
        if (fast) {
          var frame = node.querySelector('iframe');
          if (frame) {
            frame.remove();
            if (window.artFastYoutube) window.artFastYoutube.prepare(node);
          }
        } else {
          node.classList.add('acc-media-hidden');
        }
        if (!node.accPanel || !node.accPanel.isConnected || (!fast && node.accPanel.parentNode !== node.parentNode)) {
          if (node.accPanel) node.accPanel.remove();
          node.accPanel = panel(node, name, fast);
        }
      } else {
        if (node.accPanel) node.accPanel.remove();
        node.accPanel = null;
        node.classList.remove('acc-media-hidden');
        if (fast && !play && !node.querySelector('iframe') && window.artFastYoutube) {
          window.artFastYoutube.prepare(node);
        }
        if (!fast && name && node.hasAttribute('data-acc-src')) {
          // Restore deferred frames after the parser finishes initializing them.
          if (document.readyState === 'loading') return;
          node.removeAttribute('data-acc-src');
          nativeSet.call(node, 'src', value);
        }
      }
    }

    function scan(root) {
      if (root.matches && root.matches(selector)) visit(root);
      root.querySelectorAll(selector).forEach(visit);
    }

    // Stop programmatic navigation before the browser schedules a request.
    function defer(frame, key, value) {
      if (sources.indexOf(key) < 0) return false;
      if (!granted && service(value)) {
        nativeSet.call(frame, 'data-acc-src', value);
        frame.removeAttribute(key);
        return true;
      }
      if (key === 'src') frame.removeAttribute('data-acc-src');
      return false;
    }
    framePrototype.setAttribute = function (key, value) {
      if (!defer(this, String(key).toLowerCase(), value)) nativeSet.call(this, key, value);
    };
    if (src && src.configurable) {
      Object.defineProperty(framePrototype, 'src', {
        configurable: true, enumerable: src.enumerable, get: src.get,
        set: function (value) {
          if (!defer(this, 'src', value)) src.set.call(this, value);
        }
      });
    }

    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', function () {
        if (granted) scan(document);
      }, {once: true});
    }

    new MutationObserver(function (records) {
      records.forEach(function (record) {
        if (record.type === 'attributes' && record.target.tagName === 'IFRAME') visit(record.target);
        record.removedNodes.forEach(function (node) {
          if (!node.isConnected && node.accPanel) node.accPanel.remove();
        });
        record.addedNodes.forEach(function (node) {
          if (node.nodeType === 1) scan(node);
        });
      });
    }).observe(document, {subtree: true, childList: true, attributes: true, attributeFilter: sources.concat('data-acc-src')});

    return {
      update: function (allowed) {
        granted = allowed;
        scan(document);
      },
      blocked: function () { return !granted; },
      protectFrame: function (frame) {
        var changed = false;
        sources.forEach(function (key) {
          var value = frame.getAttribute(key);
          if (value && defer(frame, key, value)) changed = true;
        });
        return changed;
      },
      youtubeBlocked: function () { return !!rules['*.youtube.com'] && !granted; },
      scan: scan
    };
  }

  function protectInsertedContent(media, fonts) {
    // Inspect relevant fragments in an inert template before dynamic insertion.
    var html = Object.getOwnPropertyDescriptor(Element.prototype, 'innerHTML');
    var insert = Element.prototype.insertAdjacentHTML;
    function protect(markup) {
      if (typeof markup !== 'string') return markup;
      var checkFonts = fonts && /<(link|style)\b/i.test(markup);
      if (!checkFonts && (!media || !media.blocked() || !/<iframe\s/i.test(markup))) return markup;
      var template = document.createElement('template');
      html.set.call(template, markup);
      var changed = false;
      if (checkFonts) {
        template.content.querySelectorAll('link,style').forEach(function (node) {
          var original = node.outerHTML;
          fonts.visit(node);
          if (node.outerHTML !== original) changed = true;
        });
      }
      if (media && media.blocked()) {
        template.content.querySelectorAll('iframe').forEach(function (frame) {
          if (media.protectFrame(frame)) changed = true;
        });
      }
      return changed ? html.get.call(template) : markup;
    }
    if (html && html.configurable) {
      Object.defineProperty(Element.prototype, 'innerHTML', {
        configurable: true, enumerable: html.enumerable, get: html.get,
        set: function (value) { html.set.call(this, protect(value)); }
      });
      Element.prototype.insertAdjacentHTML = function (position, value) {
        return insert.call(this, position, protect(value));
      };
    }
  }
{/literal}
