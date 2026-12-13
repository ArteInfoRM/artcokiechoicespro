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

(function () {
  'use strict';

  const payload = document.currentScript && document.currentScript.dataset.preview;
  if (payload) {
    const banner = JSON.parse(window.atob(payload));
    banner.layout.preview = true;
    window.cookieChoices.showBanner(banner);
    return;
  }

  const dialog = document.getElementById('acc-preview-dialog');
  const openButton = document.getElementById('acc-preview-open');
  const frame = dialog.querySelector('iframe');
  const picker = dialog.querySelector('select');
  const template = document.getElementById('acc-preview-source');
  const field = (name) => document.querySelector(`#template_2 [name="ARTCOKIECHOICESPRO_${name}"]`);
  const style = field('BANNER_STYLE');
  if (!style) return;

  // Keep the frame scripts out of the back-office asset pipeline.
  const appendScript = (url) => {
    const script = document.createElement('script');
    script.src = url;
    script.defer = true;
    template.content.appendChild(script);
    return script;
  };
  appendScript(template.dataset.engine);
  const client = appendScript(template.dataset.client);

  style.insertAdjacentElement('afterend', openButton);
  Array.from(style.options).forEach((option) => picker.appendChild(option.cloneNode(true)));

  function render() {
    const banner = JSON.parse(window.atob(dialog.dataset.banner));
    const layout = banner.layout;
    layout.style = Number(picker.value);
    layout.position = field('POSITION').value;
    const shadow = document.querySelector('#template_2 [name="ARTCOKIECHOICESPRO_SHADOW"]:checked');
    layout.shadow = !!shadow && shadow.value === '1';
    Object.keys(layout.colours).forEach((key) => {
      const colour = field(key + '_COLOR').value;
      if (/^#(?:[\da-f]{3}|[\da-f]{6})$/i.test(colour)) layout.colours[key] = colour;
    });
    if (layout.style === 2) banner.customize = layout.details;
    if (layout.style === 3) banner.customize = layout.more;

    // Only the encoded configuration enters the static frame template.
    const ascii = JSON.stringify(banner).replace(/[^\x00-\x7f]/g, (c) =>
      '\\u' + ('0000' + c.charCodeAt(0).toString(16)).slice(-4));
    client.dataset.preview = window.btoa(ascii);
    frame.srcdoc = '<!doctype html>' + template.innerHTML;
  }

  openButton.addEventListener('click', () => {
    picker.value = style.value;
    dialog.showModal();
    render();
  });
  picker.addEventListener('change', () => {
    style.value = picker.value;
    style.dispatchEvent(new Event('change', { bubbles: true }));
    render();
  });
  const sizes = dialog.querySelectorAll('[data-width]');
  sizes.forEach((button) => {
    button.addEventListener('click', () => {
      sizes.forEach((item) => item.setAttribute('aria-pressed', String(item === button)));
      frame.classList.toggle('acc-mobile', button.dataset.width === 'mobile');
      render();
    });
  });
  document.getElementById('acc-preview-reset').addEventListener('click', render);
  document.getElementById('acc-preview-close').addEventListener('click', () => dialog.close());
  dialog.addEventListener('close', () => frame.removeAttribute('srcdoc'));
}());
