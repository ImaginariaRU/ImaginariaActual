{include file='admin/header.tpl'}

<div class="adm-card">
    <h2>Домены регистрации</h2>
    <p>
        Режим проверки доменов (<code>general.reg.restrictions</code>):
        {if $sRestrictionsMode == 'black'}
            <strong>black</strong> — запрещены домены из чёрного списка, остальные разрешены.
        {else}
            <strong>white</strong> — разрешены только домены из белого списка, остальные запрещены.
        {/if}
    </p>
    <p class="adm-muted">
        Правила содержат только домены после <code>@</code> (например, <code>mail.ru</code>), полные адреса не принимаются.
        Списки проверяются только при регистрации; смена email администратором и авторизация по доменам не ограничиваются.
        Кэш: <code>Admin:emails_allowed</code>, <code>Admin:emails_denied</code>.
    </p>
</div>

<div class="adm-card">
    <h2>Добавить или изменить домен</h2>
    <form method="post" action="{router page='admin'}emails/">
        <input type="hidden" name="security_ls_key" value="{$LIVESTREET_SECURITY_KEY}">
        <input type="hidden" name="action" value="save">
        <div class="adm-form-row">
            <label for="adm_domain">Домен</label>
            <input type="text" id="adm_domain" name="domain" class="adm-input" placeholder="mail.ru" required>
        </div>
        <div class="adm-form-row">
            <label for="adm_mode">Правило</label>
            <select id="adm_mode" name="mode" class="adm-select">
                <option value="allowed">белый список (разрешён)</option>
                <option value="denied">чёрный список (запрещён)</option>
            </select>
        </div>
        <div class="adm-form-row">
            <label for="adm_comment">Комментарий</label>
            <input type="text" id="adm_comment" name="comment" class="adm-input" maxlength="255">
        </div>
        <button type="submit" class="adm-btn adm-btn-primary">Сохранить домен</button>
    </form>
</div>

<div class="adm-card">
    <h2>Списки доменов</h2>
    <div class="adm-table-wrap">
        <table class="adm-table">
            <thead>
                <tr>
                    <th>Домен</th>
                    <th>Правило</th>
                    <th>Комментарий</th>
                    <th>Изменён</th>
                    <th>Действие</th>
                </tr>
            </thead>
            <tbody>
                {if $aDomains}
                    {foreach from=$aDomains item=oDomain}
                        <tr>
                            <td><code>{$oDomain->getDomain()|escape:'html'}</code></td>
                            <td>
                                {if $oDomain->isAllowed()}
                                    <span class="adm-badge adm-badge-success">белый список</span>
                                {else}
                                    <span class="adm-badge adm-badge-danger">чёрный список</span>
                                {/if}
                            </td>
                            <td>{$oDomain->getComment()|default:'—'|escape:'html'}</td>
                            <td class="nowrap">{$oDomain->getDateAdd()|escape:'html'}</td>
                            <td class="nowrap">
                                <form method="post" action="{router page='admin'}emails/" class="adm-inline-form" data-confirm="Удалить правило для домена {$oDomain->getDomain()|escape:'html'}?">
                                    <input type="hidden" name="security_ls_key" value="{$LIVESTREET_SECURITY_KEY}">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="domain" value="{$oDomain->getDomain()|escape:'html'}">
                                    <button type="submit" class="adm-btn adm-btn-sm adm-btn-danger">Удалить</button>
                                </form>
                            </td>
                        </tr>
                    {/foreach}
                {else}
                    <tr><td colspan="5" class="adm-empty">Правил нет.</td></tr>
                {/if}
            </tbody>
        </table>
    </div>
</div>

{include file='admin/footer.tpl'}
