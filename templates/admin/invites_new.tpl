{include file='admin/header.tpl'}

<div class="adm-card">
    <div class="adm-actions" style="margin-bottom:14px">
        <a href="{router page='admin'}invites/" class="adm-btn">← К списку инвайтов</a>
    </div>
    <h2>Создание инвайтов</h2>
    <form method="post" action="{router page='admin'}invites/new/">
        <input type="hidden" name="security_ls_key" value="{$LIVESTREET_SECURITY_KEY}">
        <input type="hidden" name="action" value="create">
        <div class="adm-form-row">
            <label><input type="radio" name="mode" value="count" checked> Сгенерировать коды</label>
            <input type="number" name="count" class="adm-input" min="1" max="100" value="1" style="max-width:120px">
            <span class="adm-muted">шт.</span>
        </div>
        <div class="adm-form-row">
            <label><input type="radio" name="mode" value="mail"> Создать и отправить на email</label>
            <textarea name="emails" class="adm-textarea" style="min-height:90px" placeholder="адреса через запятую, пробел или перенос строки"></textarea>
        </div>
        <button type="submit" class="adm-btn adm-btn-primary">Создать</button>
    </form>
</div>

{if $aNewInvites}
<div class="adm-card">
    <h2>Созданные инвайты</h2>
    <div class="adm-table-wrap">
        <table class="adm-table">
            <thead><tr><th>Кому / метка</th><th>Код</th></tr></thead>
            <tbody>
                {foreach from=$aNewInvites item=aItem}
                    <tr>
                        <td>{$aItem.label|escape:'html'}</td>
                        <td><code>{$aItem.code|escape:'html'}</code></td>
                    </tr>
                {/foreach}
            </tbody>
        </table>
    </div>
</div>
{/if}

{include file='admin/footer.tpl'}
