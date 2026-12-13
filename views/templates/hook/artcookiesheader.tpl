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

<link rel="stylesheet" href="{$acc_banner_css|escape:'htmlall':'UTF-8'}">
{if !empty($acc_local_fonts)}
<link rel="stylesheet" href="{$acc_local_fonts|escape:'htmlall':'UTF-8'}">
{/if}
{include file='module:artcokiechoicespro/views/templates/hook/tracking.tpl'}
<style type="text/css">
{literal}
iframe.acc-media-hidden {
  display: none !important;
}

.acc-media-panel {
  display: flex;
  box-sizing: border-box;
  width: 100%;
  min-height: 12rem;
  padding: 1rem;
  flex-direction: column;
  align-items: center;
  justify-content: safe center;
  gap: .55rem;
  background: #122335;
  color: #fff;
  text-align: center;
  font: normal .94rem/1.35 system-ui, sans-serif;
  overflow: auto;
  overflow-wrap: anywhere;
}

.acc-media-panel > span {
  max-width: 46ch;
}

.acc-media-panel button {
  padding: .5rem .85rem;
  border: 1px solid #fff;
  border-radius: .4rem;
  background: #fff;
  color: #122335;
  cursor: pointer;
  font: inherit;
}

.acc-media-panel button:last-child {
  background: transparent;
  color: #fff;
}

.youtube-player > .acc-media-panel,
.tecrextrainfo-video > .acc-media-panel,
.embed-responsive > .acc-media-panel {
  position: absolute;
  inset: 0;
  z-index: 3;
  height: 100%;
  min-height: 0;
  max-width: none !important;
  background: rgba(12, 26, 42, .88);
}
{/literal}
</style>
