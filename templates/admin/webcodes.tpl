{include file='admin/header.tpl'}

<div class="adm-card">
    <h2>Веб-коды</h2>
    <p class="adm-muted">Коды выводятся в соответствующих хуках шаблона без экранирования. Изменение сохраняется отдельной версией.</p>
</div>

{foreach from=$aWebcodeFields key=sField item=sCode}
    <fieldset class="adm-code-field">
        <legend><code>{$sField|escape:'html'}</code></legend>
        <form method="post" action="{router page='admin'}webcodes/">
            <input type="hidden" name="security_ls_key" value="{$LIVESTREET_SECURITY_KEY}">
            <input type="hidden" name="action" value="save_code">
            <input type="hidden" name="field" value="{$sField|escape:'html'}">
            <textarea name="code" class="adm-code-textarea" rows="8" readonly>{$sCode|escape:'html'}</textarea>
            <div class="adm-code-actions">
                <button type="button" class="adm-btn js-code-cancel" style="display:none">Отмена</button>
                <button type="button" class="adm-btn js-code-edit">Изменить</button>
            </div>
        </form>
    </fieldset>
{/foreach}

{include file='admin/footer.tpl'}
