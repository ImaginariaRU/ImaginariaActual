{include file='admin/header.tpl'}

<div class="adm-card">
    <form method="get" action="{router page='admin'}invites/" class="adm-filters">
        <div class="adm-form-row">
            <label>Код</label>
            <input type="text" name="code" class="adm-input" value="{$aFilter.code|escape:'html'}">
        </div>
        <div class="adm-form-row">
            <label>От кого</label>
            <input type="text" name="from" class="adm-input" value="{$aFilter.from|escape:'html'}">
        </div>
        <div class="adm-form-row">
            <label>Кому</label>
            <input type="text" name="to" class="adm-input" value="{$aFilter.to|escape:'html'}">
        </div>
        <div class="adm-form-row">
            <label>Статус</label>
            <select name="used" class="adm-select">
                <option value="">все</option>
                <option value="0"{if $aFilter.used === '0'} selected{/if}>не использован</option>
                <option value="1"{if $aFilter.used === '1'} selected{/if}>использован</option>
            </select>
        </div>
        <button type="submit" class="adm-btn adm-btn-primary">Найти</button>
        <a href="{router page='admin'}invites/" class="adm-btn">Сбросить</a>
        <a href="{router page='admin'}invites/new/" class="adm-btn adm-btn-primary">+ Создать инвайты</a>
    </form>
</div>

<div class="adm-card">
    <div class="adm-toolbar">
        <span class="adm-muted">Всего: {$iCount}</span>
    </div>

    <form method="post" action="{router page='admin'}invites/" id="invites-bulk-form" data-confirm="Удалить отмеченные неиспользованные инвайты?">
        <input type="hidden" name="security_ls_key" value="{$LIVESTREET_SECURITY_KEY}">
        <input type="hidden" name="action" value="delete">
        <div class="adm-toolbar">
            <button type="submit" class="adm-btn adm-btn-danger">Удалить отмеченные</button>
        </div>
        {include file='admin/paging.tpl'}

        <div class="adm-table-wrap">
            <table class="adm-table">
                <thead>
                    <tr>
                        <th class="adm-checkbox-col"><label class="adm-checkbox-hit"><input type="checkbox" data-check-all="invites-bulk-form"></label></th>
                        <th><a href="{$aSortUrls.id|escape:'html'}">ID</a></th>
                        <th><a href="{$aSortUrls.code|escape:'html'}">Код</a></th>
                        <th><a href="{$aSortUrls.from|escape:'html'}">От кого</a></th>
                        <th><a href="{$aSortUrls.date_add|escape:'html'}">Дата создания</a></th>
                        <th><a href="{$aSortUrls.to|escape:'html'}">Кому использован</a></th>
                        <th><a href="{$aSortUrls.date_used|escape:'html'}">Дата использования</a></th>
                    </tr>
                </thead>
                <tbody>
                    {if $aInvites}
                        {foreach from=$aInvites item=aInvite}
                            <tr>
                                <td class="adm-checkbox-col">
                                    {if !$aInvite.invite_used}
                                        <label class="adm-checkbox-hit"><input type="checkbox" name="ids[]" value="{$aInvite.invite_id}"></label>
                                    {else}
                                        <span class="adm-muted">—</span>
                                    {/if}
                                </td>
                                <td>{$aInvite.invite_id}</td>
                                <td><code>{$aInvite.invite_code|escape:'html'}</code></td>
                                <td><a href="{router page='admin'}users/{$aInvite.user_from_id}/">{$aInvite.from_login|escape:'html'}</a></td>
                                <td class="nowrap">{$aInvite.invite_date_add|escape:'html'}</td>
                                <td>
                                    {if $aInvite.user_to_id}
                                        <a href="{router page='admin'}users/{$aInvite.user_to_id}/">{$aInvite.to_login|escape:'html'}</a>
                                    {else}
                                        <span class="adm-muted">—</span>
                                    {/if}
                                </td>
                                <td class="nowrap">{$aInvite.invite_date_used|default:'—'|escape:'html'}</td>
                            </tr>
                        {/foreach}
                    {else}
                        <tr><td colspan="7" class="adm-empty">Инвайтов не найдено.</td></tr>
                    {/if}
                </tbody>
            </table>
        </div>
    </form>
    {include file='admin/paging.tpl'}
</div>

{include file='admin/footer.tpl'}
