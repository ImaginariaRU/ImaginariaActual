{if $aPaging && $aPaging.total > 1}
<div class="adm-pagination">
    {if $aPaging.compact}
        {foreach from=$aPaging.items item=aItem}
            {if $aItem.disabled}
                <span class="is-disabled">{$aItem.label|escape:'html'}</span>
            {elseif $aItem.current}
                <span class="is-current">{$aItem.label|escape:'html'}</span>
            {else}
                <a href="{$aItem.url|escape:'html'}">{$aItem.label|escape:'html'}</a>
            {/if}
        {/foreach}
    {else}
        {if $aPaging.prev}<a href="{$aPaging.prev|escape:'html'}">← Назад</a>{/if}
        {foreach from=$aPaging.pages item=aPage}
            {if $aPage.current}
                <span class="is-current">{$aPage.num}</span>
            {else}
                <a href="{$aPage.url|escape:'html'}">{$aPage.num}</a>
            {/if}
        {/foreach}
        {if $aPaging.next}<a href="{$aPaging.next|escape:'html'}">Вперёд →</a>{/if}
    {/if}
</div>
{/if}
