{include file='admin/header.tpl'}

<div class="adm-card">
    <h2>{if $oFieldEdit}Редактирование поля «{$oFieldEdit->getTitle()|escape:'html'}»{else}Добавить поле{/if}</h2>
    <form method="post" action="{if $oFieldEdit}{router page='admin'}userfields/edit/{$oFieldEdit->getId()}/{else}{router page='admin'}userfields/{/if}">
        <input type="hidden" name="security_ls_key" value="{$LIVESTREET_SECURITY_KEY}">
        <input type="hidden" name="action" value="save">
        {if $oFieldEdit}<input type="hidden" name="id" value="{$oFieldEdit->getId()}">{/if}
        <div class="adm-form-row">
            <label for="uf_type">Тип</label>
            <select id="uf_type" name="type" class="adm-select">
                <option value=""></option>
                {foreach from=$aUserFieldTypes item=sType}
                    <option value="{$sType|escape:'html'}"{if $oFieldEdit && $oFieldEdit->getType() == $sType} selected{/if}>{$sType|escape:'html'}</option>
                {/foreach}
            </select>
        </div>
        <div class="adm-form-row">
            <label for="uf_name">Имя (уникальное)</label>
            <input type="text" id="uf_name" name="name" class="adm-input" value="{if $oFieldEdit}{$oFieldEdit->getName()|escape:'html'}{/if}" required>
        </div>
        <div class="adm-form-row">
            <label for="uf_title">Заголовок</label>
            <input type="text" id="uf_title" name="title" class="adm-input" value="{if $oFieldEdit}{$oFieldEdit->getTitle()|escape:'html'}{/if}" required>
        </div>
        <div class="adm-form-row">
            <label for="uf_pattern">Шаблон (значение подставляется вместо * )</label>
            <input type="text" id="uf_pattern" name="pattern" class="adm-input" value="{if $oFieldEdit}{$oFieldEdit->getPattern()|escape:'html'}{/if}">
        </div>
        <div class="adm-actions">
            <button type="submit" class="adm-btn adm-btn-primary">{if $oFieldEdit}Сохранить{else}Добавить{/if}</button>
            {if $oFieldEdit}<a href="{router page='admin'}userfields/" class="adm-btn">Отмена</a>{/if}
        </div>
    </form>
</div>

<div class="adm-card">
    <h2>Список полей</h2>
    <div class="adm-table-wrap">
        <table class="adm-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Тип</th>
                    <th>Имя</th>
                    <th>Заголовок</th>
                    <th>Шаблон</th>
                    <th>Действия</th>
                </tr>
            </thead>
            <tbody>
                {if $aFields}
                    {foreach from=$aFields item=oField}
                        <tr>
                            <td>{$oField->getId()}</td>
                            <td>{$oField->getType()|escape:'html'}</td>
                            <td><code>{$oField->getName()|escape:'html'}</code></td>
                            <td>{$oField->getTitle()|escape:'html'}</td>
                            <td>{$oField->getPattern()|default:'—'|escape:'html'}</td>
                            <td class="nowrap">
                                <a href="{router page='admin'}userfields/edit/{$oField->getId()}/" class="adm-btn adm-btn-sm">Редактировать</a>
                                <form method="post" action="{router page='admin'}userfields/" class="adm-inline-form" data-confirm="Удалить поле «{$oField->getTitle()|escape:'html'}» и все его значения?">
                                    <input type="hidden" name="security_ls_key" value="{$LIVESTREET_SECURITY_KEY}">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="{$oField->getId()}">
                                    <button type="submit" class="adm-btn adm-btn-sm adm-btn-danger">Удалить</button>
                                </form>
                            </td>
                        </tr>
                    {/foreach}
                {else}
                    <tr><td colspan="6" class="adm-empty">Полей нет.</td></tr>
                {/if}
            </tbody>
        </table>
    </div>
</div>

{include file='admin/footer.tpl'}
