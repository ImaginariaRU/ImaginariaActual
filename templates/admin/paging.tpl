{if $aPaging && $aPaging.total > 1}
<div class="adm-pagination">
    {if $aPaging.prev}<a href="{$aPaging.prev|escape:'html'}">← Назад</a>{/if}
    {foreach from=$aPaging.pages item=aPage}
        {if $aPage.current}
            <span class="is-current">{$aPage.num}</span>
        {else}
            <a href="{$aPage.url|escape:'html'}">{$aPage.num}</a>
        {/if}
    {/foreach}
    {if $aPaging.next}<a href="{$aPaging.next|escape:'html'}">Вперёд →</a>{/if}
</div>
{/if}
