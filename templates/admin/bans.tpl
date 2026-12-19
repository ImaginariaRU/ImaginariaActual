{include file='admin/header.tpl'}

<div class="adm-card">
    <h2>Забанить пользователя</h2>
    <form method="post" action="{router page='admin'}bans/">
        <input type="hidden" name="security_ls_key" value="{$LIVESTREET_SECURITY_KEY}">
        <input type="hidden" name="action" value="ban">
        <div class="adm-form-row">
            <label for="adm_ban_identity">Логин или email</label>
            <input type="text" id="adm_ban_identity" name="identity" class="adm-input" required>
        </div>
        <div class="adm-form-row">
            <label>Срок</label>
            <label style="font-weight:400"><input type="radio" name="ban_period" value="unlim" checked> бессрочно</label>
            <label style="font-weight:400"><input type="radio" name="ban_period" value="days"> на</label>
            <input type="number" name="ban_days" class="adm-input" min="1" value="7" style="max-width:100px"> дней
        </div>
        <div class="adm-form-row">
            <label for="adm_ban_comment">Причина</label>
            <input type="text" id="adm_ban_comment" name="ban_comment" class="adm-input" maxlength="255">
        </div>
        <button type="submit" class="adm-btn adm-btn-danger" data-confirm="Забанить пользователя?">Забанить</button>
    </form>
</div>

<div class="adm-card">
    <div class="adm-toolbar">
        <span class="adm-muted">Активных банов: {$iCount}</span>
    </div>
    {include file='admin/paging.tpl'}

    <div class="adm-table-wrap">
        <table class="adm-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Логин</th>
                    <th>Email</th>
                    <th>Регистрация</th>
                    <th>Дата бана</th>
                    <th>Бан до</th>
                    <th>Причина</th>
                    <th>Действие</th>
                </tr>
            </thead>
            <tbody>
                {if $aBans}
                    {foreach from=$aBans item=aBan}
                        <tr>
                            <td>{$aBan.user_id}</td>
                            <td><a href="{router page='admin'}users/{$aBan.user_id}/">{$aBan.user_login|escape:'html'}</a></td>
                            <td>{$aBan.user_mail|escape:'html'}</td>
                            <td class="nowrap">{$aBan.user_date_register|escape:'html'}</td>
                            <td class="nowrap">{$aBan.bandate|escape:'html'}</td>
                            <td class="nowrap">{if $aBan.banunlim}бессрочно{else}{$aBan.banline|escape:'html'}{/if}</td>
                            <td>{$aBan.bancomment|default:'—'|escape:'html'}</td>
                            <td class="nowrap">
                                <form method="post" action="{router page='admin'}bans/" class="adm-inline-form" data-confirm="Снять бан с {$aBan.user_login|escape:'html'}?">
                                    <input type="hidden" name="security_ls_key" value="{$LIVESTREET_SECURITY_KEY}">
                                    <input type="hidden" name="action" value="unban">
                                    <input type="hidden" name="user_id" value="{$aBan.user_id}">
                                    <button type="submit" class="adm-btn adm-btn-sm">Разбанить</button>
                                </form>
                            </td>
                        </tr>
                    {/foreach}
                {else}
                    <tr><td colspan="8" class="adm-empty">Активных банов нет.</td></tr>
                {/if}
            </tbody>
        </table>
    </div>
    {include file='admin/paging.tpl'}
</div>

{include file='admin/footer.tpl'}
