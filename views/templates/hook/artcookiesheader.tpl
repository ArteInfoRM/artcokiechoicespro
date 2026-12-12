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
#cookieChoiceInfo {ldelim}
		background-color: {$artcookies_bcolor|escape:'htmlall':'UTF-8'} !important;
		color: {$artcookies_txtcolor|escape:'htmlall':'UTF-8'} !important;
		{if $artcookies_shadow == 1}
		box-shadow:0 0 6px {$artcookies_cshadow|escape:'htmlall':'UTF-8'} !important;
		{/if}
{rdelim}
#cookieChoiceInfo #InformativaClick {ldelim}
	color: {$artcookies_txtcolor|escape:'htmlall':'UTF-8'} !important;
	{rdelim}
#cookieChoiceInfo #InformativaAccetto,
#cookieChoiceInfo #InformativaReject,
#cookieChoiceInfo #InformativaCustomize,
#InformativaPreferencesModal #InformativaAccetto,
#InformativaPreferencesModal #InformativaReject,
#InformativaPreferencesModal #InformativaSavePreferences {ldelim}
	background: {$artcookies_button|escape:'htmlall':'UTF-8'} !important;
	color: {$artcookies_tbutton|escape:'htmlall':'UTF-8'} !important;
{rdelim}

#InformativaPreferencesModal .artcookie-preferences-header {ldelim}
	border-top: 4px solid {$artcookies_button|escape:'htmlall':'UTF-8'} !important;
{rdelim}

#cookieChoiceInfo {ldelim}
{if $artcookies_position == 'bottom'}
bottom:0;
left:0;
width:100%;
transform:none;
{elseif $artcookies_position == 'center'}
top:50%;
left:50%;
width:calc(100% - 32px);
max-width:720px;
border-radius:8px;
transform:translate(-50%, -50%);
{else}
top:0;
left:0;
width:100%;
transform:none;
{/if}
{rdelim}
</style>
