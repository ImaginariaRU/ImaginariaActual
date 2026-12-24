{include file='admin/header.tpl'}

<div class="adm-card">
    <form method="get" action="{router page='admin'}users/" class="adm-filters adm-filters-stacked" id="users-filter-form">
        <div class="adm-filters-row">
            <div class="adm-form-row">
                <label>Логин</label>
                <input type="text" name="login" class="adm-input" value="{$aFilter.login|escape:'html'}">
            </div>
            <div class="adm-form-row">
                <label>Email</label>
                <input type="text" name="email" class="adm-input" value="{$aFilter.email|escape:'html'}">
            </div>
            <div class="adm-form-row">
                <label>Регистрация с</label>
                <input type="date" name="date_from" class="adm-input" value="{$aFilter.date_from|escape:'html'}">
            </div>
            <div class="adm-form-row">
                <label>по</label>
                <input type="date" name="date_to" class="adm-input" value="{$aFilter.date_to|escape:'html'}">
            </div>
            <div class="adm-form-row">
                <label>Активация</label>
                <select name="activate" class="adm-select">
                    <option value="">все</option>
                    <option value="1"{if $aFilter.activate === '1'} selected{/if}>активированные</option>
                    <option value="0"{if $aFilter.activate === '0'} selected{/if}>неактивированные</option>
                </select>
            </div>
            <div class="adm-form-row">
                <label>Админ</label>
                <select name="admin" class="adm-select">
                    <option value="">все</option>
                    <option value="1"{if $aFilter.admin === '1'} selected{/if}>да</option>
                    <option value="0"{if $aFilter.admin === '0'} selected{/if}>нет</option>
                </select>
            </div>
            <div class="adm-form-row">
                <label>Бан</label>
                <select name="banned" class="adm-select">
                    <option value="">все</option>
                    <option value="1"{if $aFilter.banned === '1'} selected{/if}>забаненные</option>
                    <option value="0"{if $aFilter.banned === '0'} selected{/if}>не забаненные</option>
                </select>
            </div>
            <div class="adm-form-row">
                <label>Мёртвые души</label>
                <select name="dead_souls" class="adm-select">
                    <option value="">все</option>
                    <option value="1"{if $aFilter.dead_souls === '1'} selected{/if}>только мёртвые души</option>
                    <option value="0"{if $aFilter.dead_souls === '0'} selected{/if}>исключить мёртвых душ</option>
                </select>
            </div>
            <input type="hidden" name="sort" value="{$sSort|escape:'html'}">
            <input type="hidden" name="order" value="{$sOrder|escape:'html'}">
        </div>
        <div class="adm-filters-row">
            <div class="adm-date-presets">
                {foreach from=$aDatePresets item=aPreset}
                    <button type="button" class="adm-btn js-date-preset" data-date-from="{$aPreset.from|escape:'html'}" data-date-to="{$aPreset.to|escape:'html'}">{$aPreset.label|escape:'html'}</button>
                {/foreach}
            </div>
            <div class="adm-filters-actions">
                <a href="{router page='admin'}users/" class="adm-btn">Сбросить</a>
                <button type="submit" class="adm-btn adm-btn-primary">Найти</button>
            </div>
        </div>
    </form>
</div>

<div class="adm-card">
    <div class="adm-toolbar">
        <span class="adm-muted">Всего: {$iCount}</span>
        <a href="{router page='admin'}users/add/" class="adm-btn adm-btn-primary" style="margin-left:auto">Создать пользователя</a>
    </div>

    <form method="post" action="{router page='admin'}users/" id="users-bulk-form" data-confirm="Выполнить выбранное действие для отмеченных пользователей?">
        <input type="hidden" name="security_ls_key" value="{$LIVESTREET_SECURITY_KEY}">
        <input type="hidden" name="login" value="{$aFilter.login|escape:'html'}">
        <input type="hidden" name="email" value="{$aFilter.email|escape:'html'}">
        <input type="hidden" name="activate" value="{$aFilter.activate|escape:'html'}">
        <input type="hidden" name="admin" value="{$aFilter.admin|escape:'html'}">
        <input type="hidden" name="banned" value="{$aFilter.banned|escape:'html'}">
        <input type="hidden" name="dead_souls" value="{$aFilter.dead_souls|escape:'html'}">
        <input type="hidden" name="date_from" value="{$aFilter.date_from|escape:'html'}">
        <input type="hidden" name="date_to" value="{$aFilter.date_to|escape:'html'}">
        <input type="hidden" name="sort" value="{$sSort|escape:'html'}">
        <input type="hidden" name="order" value="{$sOrder|escape:'html'}">
        <div class="adm-toolbar">
            <select name="bulk_action" class="adm-select" style="max-width:220px">
                <option value="ban">Забанить</option>
                <option value="unban">Разбанить</option>
                <option value="activate">Активировать</option>
                <option value="admin_add">Выдать админа</option>
                <option value="admin_remove">Снять админа</option>
                <option value="delete">Удалить</option>
            </select>
            <input type="number" name="ban_days" class="adm-input" style="max-width:100px" min="0" placeholder="дней (0 = бессрочно)">
            <input type="text" name="ban_comment" class="adm-input" style="max-width:260px" placeholder="причина бана">
            <button type="submit" class="adm-btn adm-btn-danger">Применить к отмеченным</button>
        </div>

        {include file='admin/paging.tpl'}

        <div class="adm-table-wrap">
            <table class="adm-table adm-table-users">
                <thead>
                    <tr>
                        <th class="adm-checkbox-col" style="width: 40px"><label class="adm-checkbox-hit"><input type="checkbox" data-check-all="users-bulk-form"></label></th>
                        <th class="adm-cell-center" style="width: 65px"><a href="{$aSortUrls.id|escape:'html'}">ID</a></th>
                        <th><a href="{$aSortUrls.login|escape:'html'}">Логин</a></th>
                        <th><a href="{$aSortUrls.register|escape:'html'}">Регистрация</a></th>
                        <th class="adm-cell-center" style="width: 65px"><a href="{$aSortUrls.activate|escape:'html'}">АКТ.</a></th>
                        <th><a href="{$aSortUrls.mail|escape:'html'}">Email</a></th>
                        <th class="adm-cell-center" style="width: 165px"><a href="{$aSortUrls.last|escape:'html'}">Last activity</a></th>
                        <th class="adm-cell-center" style="width: 75px"><a href="{$aSortUrls.topics|escape:'html'}">Посты</a></th>
                        <th class="adm-cell-center" style="width: 80px"><a href="{$aSortUrls.comments|escape:'html'}">Комм.</a></th>
                        <th class="adm-cell-center" style="width: 145px"><a href="{$aSortUrls.votes|escape:'html'}">Votes</a></th>
                    </tr>
                </thead>
                <tbody>
                    {if $aUsers}
                        {foreach from=$aUsers item=aUser}
                            <tr class="{if $aUser.ban}adm-row-banned{elseif $aUser.user_is_administrator}adm-row-admin{/if}">
                                <td class="adm-checkbox-col"><label class="adm-checkbox-hit"><input type="checkbox" name="ids[]" value="{$aUser.user_id}"></label></td>
                                <td class="adm-cell-center">{$aUser.user_id}</td>
                                <td class="adm-col-wrap">
                                    <a href="{router page='admin'}users/{$aUser.user_id}/">{$aUser.user_login|escape:'html'}</a>
                                </td>
                                <td class="nowrap">{$aUser.user_date_register|escape:'html'}</td>
                                <td class="nowrap adm-cell-center">
                                    {if $aUser.user_activate}
                                        <span class="adm-mark-ok" title="активирован">✓</span>
                                    {else}
                                        <span class="adm-mark-no" title="не активирован">✗</span>
                                    {/if}
                                </td>
                                <td class="adm-col-wrap">{$aUser.user_mail|escape:'html'}</td>
                                <td class="adm-cell-center nowrap">{$aUser.session_date_last|default:'—'|escape:'html'}</td>
                                <td class="adm-cell-center{if $aUser.count_topics == 0} adm-count-zero{/if}">{$aUser.count_topics}</td>
                                <td class="adm-cell-center{if $aUser.count_comments == 0} adm-count-zero{/if}">{$aUser.count_comments}</td>
                                <td class="adm-cell-center nowrap">{$aUser.count_votes} <span class="adm-muted">({$aUser.count_votes_topic}/{$aUser.count_votes_comment})</span></td>
                            </tr>
                        {/foreach}
                    {else}
                        <tr><td colspan="10" class="adm-empty">Пользователи не найдены.</td></tr>
                    {/if}
                </tbody>
            </table>
        </div>
    </form>

    {include file='admin/paging.tpl'}
</div>

{include file='admin/footer.tpl'}
