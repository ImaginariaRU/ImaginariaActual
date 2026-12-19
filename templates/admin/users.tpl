{include file='admin/header.tpl'}

<div class="adm-card">
    <form method="get" action="{router page='admin'}users/" class="adm-filters">
        <div class="adm-form-row">
            <label>Логин</label>
            <input type="text" name="login" class="adm-input" value="{$aFilter.login|escape:'html'}">
        </div>
        <div class="adm-form-row">
            <label>Email</label>
            <input type="text" name="email" class="adm-input" value="{$aFilter.email|escape:'html'}">
        </div>
        <div class="adm-form-row">
            <label>IP</label>
            <input type="text" name="ip" class="adm-input" value="{$aFilter.ip|escape:'html'}" placeholder="188.0.0.*">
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
        <input type="hidden" name="sort" value="{$sSort|escape:'html'}">
        <input type="hidden" name="order" value="{$sOrder|escape:'html'}">
        <button type="submit" class="adm-btn adm-btn-primary">Найти</button>
        <a href="{router page='admin'}users/" class="adm-btn">Сбросить</a>
    </form>
</div>

<div class="adm-card">
    <div class="adm-toolbar">
        <span class="adm-muted">Всего: {$iCount}</span>
    </div>

    <form method="post" action="{router page='admin'}users/" id="users-bulk-form" data-confirm="Выполнить выбранное действие для отмеченных пользователей?">
        <input type="hidden" name="security_ls_key" value="{$LIVESTREET_SECURITY_KEY}">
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

        <div class="adm-table-wrap">
            <table class="adm-table">
                <thead>
                    <tr>
                        <th class="adm-checkbox-col"><input type="checkbox" data-check-all="users-bulk-form"></th>
                        <th><a href="{$aSortUrls.id|escape:'html'}">ID</a></th>
                        <th><a href="{$aSortUrls.login|escape:'html'}">Логин</a></th>
                        <th><a href="{$aSortUrls.register|escape:'html'}">Регистрация</a></th>
                        <th><a href="{$aSortUrls.activate|escape:'html'}">Активация</a></th>
                        <th><a href="{$aSortUrls.mail|escape:'html'}">Email</a></th>
                        <th><a href="{$aSortUrls.last|escape:'html'}">Последняя активность</a></th>
                        <th><a href="{$aSortUrls.topics|escape:'html'}">Посты</a></th>
                        <th><a href="{$aSortUrls.comments|escape:'html'}">Комменты</a></th>
                        <th><a href="{$aSortUrls.votes|escape:'html'}">Голоса</a></th>
                        <th>Бан</th>
                        <th>Админ</th>
                    </tr>
                </thead>
                <tbody>
                    {if $aUsers}
                        {foreach from=$aUsers item=aUser}
                            <tr>
                                <td><input type="checkbox" name="ids[]" value="{$aUser.user_id}"></td>
                                <td>{$aUser.user_id}</td>
                                <td>
                                    <a href="{router page='admin'}users/{$aUser.user_id}/">{$aUser.user_login|escape:'html'}</a>
                                    {if !$aUser.user_activate}<span class="adm-badge adm-badge-muted">не активирован</span>{/if}
                                </td>
                                <td class="nowrap">{$aUser.user_date_register|escape:'html'}</td>
                                <td class="nowrap">{$aUser.activation_elapsed|escape:'html'}</td>
                                <td>{$aUser.user_mail|escape:'html'}</td>
                                <td class="nowrap">{$aUser.session_date_last|default:'—'|escape:'html'}</td>
                                <td>{$aUser.count_topics}</td>
                                <td>{$aUser.count_comments}</td>
                                <td class="nowrap">{$aUser.count_votes} <span class="adm-muted">({$aUser.count_votes_topic}/{$aUser.count_votes_comment})</span></td>
                                <td>
                                    {if $aUser.ban}
                                        <span class="adm-badge adm-badge-danger">{if $aUser.ban.banunlim}бессрочно{else}до {$aUser.ban.banline|escape:'html'}{/if}</span>
                                    {else}
                                        <span class="adm-muted">—</span>
                                    {/if}
                                </td>
                                <td>{if $aUser.user_is_administrator}<span class="adm-badge adm-badge-success">админ</span>{else}<span class="adm-muted">—</span>{/if}</td>
                            </tr>
                        {/foreach}
                    {else}
                        <tr><td colspan="12" class="adm-empty">Пользователи не найдены.</td></tr>
                    {/if}
                </tbody>
            </table>
        </div>
    </form>

    {include file='admin/paging.tpl'}
</div>

{include file='admin/footer.tpl'}
