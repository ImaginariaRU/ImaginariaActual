{foreach from=$aPagesMain item=oPage}
    {if $oPage->getUrlExternal()}
        <li><a href="{$oPage->getUrlExternal()|escape:'html'}" target="_blank" rel="noopener noreferrer">{$oPage->getTitle()}</a><i></i></li>
    {else}
        <li {if $sAction=='page' and $sEvent==$oPage->getUrl()}class="active"{/if}><a
                    href="{router page='page'}{$oPage->getUrlFull()}/">{$oPage->getTitle()}</a><i></i></li>
    {/if}
{/foreach}	