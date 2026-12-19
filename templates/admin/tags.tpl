{include file='admin/header.tpl'}

<div class="adm-card">
    <div class="adm-tabs">
        <a class="adm-tab{if $sMode == 'most'} is-active{/if}" href="{router page='admin'}tags/?mode=most">Most used</a>
        <a class="adm-tab{if $sMode == 'latest'} is-active{/if}" href="{router page='admin'}tags/?mode=latest">Latest used</a>
    </div>

    <div class="adm-toolbar">
        <span class="adm-muted">Всего тегов: {$iCount}</span>
    </div>

    <div class="adm-table-wrap">
        <table class="adm-table">
            <thead>
                <tr>
                    <th>Тег</th>
                    <th class="adm-cell-center">Использований</th>
                    <th>Последнее использование</th>
                </tr>
            </thead>
            <tbody>
                {if $aTags}
                    {foreach from=$aTags item=aTag}
                        <tr>
                            <td>
                                <a href="{router page='tag'}{$aTag.tag|escape:'url'}/" target="_blank" rel="noopener">{$aTag.tag|escape:'html'}</a>
                            </td>
                            <td class="adm-cell-center">{$aTag.usage_count}</td>
                            <td class="nowrap">{$aTag.last_used|escape:'html'}</td>
                        </tr>
                    {/foreach}
                {else}
                    <tr><td colspan="3" class="adm-empty">Тегов нет.</td></tr>
                {/if}
            </tbody>
        </table>
    </div>
    {include file='admin/paging.tpl'}
</div>

{include file='admin/footer.tpl'}
