{include file='admin/header.tpl'}

<div class="adm-card">
    <div class="adm-tabs">
        <a class="adm-tab{if $sMode == 'most'} is-active{/if}" href="{router page='admin'}tags/?mode=most">Most used</a>
        <a class="adm-tab{if $sMode == 'latest'} is-active{/if}" href="{router page='admin'}tags/?mode=latest">Latest used</a>
    </div>

    <div class="adm-toolbar">
        <span class="adm-muted">Всего тегов: {$iCount}</span>
    </div>

    {include file='admin/paging.tpl'}

    <div class="adm-table-wrap">
        <table class="adm-table adm-table-tags">
            <thead>
                <tr>
                    <th>Тег</th>
                    <th class="adm-cell-center" style="width: 110px">Used</th>
                    <th class="adm-cell-center" style="width: 180px">Last use</th>
                    <th class="adm-cell-center" style="width: 180px">Actions</th>
                </tr>
            </thead>
            <tbody>
                {if $aTags}
                    {foreach from=$aTags item=aTag}
                        <tr>
                            <td class="adm-tag-cell">
                                <a href="{router page='tag'}{$aTag.tag|escape:'url'}/" target="_blank" rel="noopener">{$aTag.tag|escape:'html'}</a>
                            </td>
                            <td class="adm-cell-center">{$aTag.usage_count}</td>
                            <td class="adm-cell-center nowrap">{$aTag.last_used|escape:'html'}</td>
                            <td class="adm-cell-center nowrap">
                                <form method="post" action="{router page='admin'}tags/" class="adm-inline-form" data-confirm="Удалить тег «{$aTag.tag|escape:'html'}» у всех топиков?">
                                    <input type="hidden" name="security_ls_key" value="{$LIVESTREET_SECURITY_KEY}">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="tag" value="{$aTag.tag|escape:'html'}">
                                    <input type="hidden" name="mode" value="{$sMode|escape:'html'}">
                                    <input type="hidden" name="page" value="{$iPage}">
                                    {if $aTag.usage_count > 20}
                                        <label class="adm-tag-confirm">
                                            <input type="checkbox" class="js-tag-delete-reveal">
                                            удалить
                                        </label>
                                        <button type="submit" class="adm-btn adm-btn-sm adm-btn-danger" style="display:none">Удалить</button>
                                    {else}
                                        <button type="submit" class="adm-btn adm-btn-sm adm-btn-danger">Удалить</button>
                                    {/if}
                                </form>
                            </td>
                        </tr>
                    {/foreach}
                {else}
                    <tr><td colspan="4" class="adm-empty">Тегов нет.</td></tr>
                {/if}
            </tbody>
        </table>
    </div>
    {include file='admin/paging.tpl'}
</div>

{include file='admin/footer.tpl'}
