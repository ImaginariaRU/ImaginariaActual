{include file='admin/header.tpl'}

<div class="adm-card">
    <form method="get" action="{router page='admin'}mailqueue/" class="adm-filters adm-filters-stacked">
        <div class="adm-filters-row">
            <div class="adm-form-row">
                <label>Получатель</label>
                <input type="text" name="to" class="adm-input" value="{$aFilter.to|escape:'html'}" placeholder="email или имя">
            </div>
            <div class="adm-form-row">
                <label>Тема</label>
                <input type="text" name="subject" class="adm-input" value="{$aFilter.subject|escape:'html'}">
            </div>
            <div class="adm-form-row">
                <label>Статус</label>
                <select name="status" class="adm-select">
                    <option value="">все</option>
                    {foreach from=$aStatusTabs item=aStatus}
                        {if $aStatus.key !== ''}
                            <option value="{$aStatus.key|escape:'html'}"{if $aFilter.status === $aStatus.key} selected{/if}>{$aStatus.label|escape:'html'}</option>
                        {/if}
                    {/foreach}
                </select>
            </div>
        </div>
        <div class="adm-filters-row">
            <div class="adm-form-row">
                <label>Создано с</label>
                <input type="date" name="date_created_from" class="adm-input" value="{$aFilter.date_created_from|escape:'html'}">
            </div>
            <div class="adm-form-row">
                <label>по</label>
                <input type="date" name="date_created_to" class="adm-input" value="{$aFilter.date_created_to|escape:'html'}">
            </div>
            <div class="adm-form-row">
                <label>Запланировано с</label>
                <input type="date" name="run_at_from" class="adm-input" value="{$aFilter.run_at_from|escape:'html'}">
            </div>
            <div class="adm-form-row">
                <label>по</label>
                <input type="date" name="run_at_to" class="adm-input" value="{$aFilter.run_at_to|escape:'html'}">
            </div>
        </div>
        <div class="adm-filters-row">
            <div class="adm-form-row">
                <label>Отправлено с</label>
                <input type="date" name="date_sent_from" class="adm-input" value="{$aFilter.date_sent_from|escape:'html'}">
            </div>
            <div class="adm-form-row">
                <label>по</label>
                <input type="date" name="date_sent_to" class="adm-input" value="{$aFilter.date_sent_to|escape:'html'}">
            </div>
            <input type="hidden" name="sort" value="{$sSort|escape:'html'}">
            <input type="hidden" name="order" value="{$sOrder|escape:'html'}">
            <div class="adm-filters-actions">
                <a href="{router page='admin'}mailqueue/" class="adm-btn">Сбросить</a>
                <button type="submit" class="adm-btn adm-btn-primary">Найти</button>
            </div>
        </div>
    </form>
</div>

<div class="adm-card">
    <div class="adm-tabs">
        {foreach from=$aStatusTabs item=aStatus}
            <a class="adm-tab{if $aStatus.active} is-active{/if}" href="{$aStatus.url|escape:'html'}">{$aStatus.label|escape:'html'} <span class="adm-badge">{$aStatus.count}</span></a>
        {/foreach}
    </div>

    <div class="adm-toolbar">
        <span class="adm-muted">Найдено писем: {$iCount}</span>
    </div>

    {include file='admin/paging.tpl'}

    <div class="adm-table-wrap">
        <table class="adm-table adm-table-mails">
            <thead>
                <tr>
                    <th class="adm-cell-center" style="width: 65px"><a href="{$aSortUrls.id|escape:'html'}">ID</a></th>
                    <th style="width: 190px"><a href="{$aSortUrls.to|escape:'html'}">Получатель</a></th>
                    <th><a href="{$aSortUrls.subject|escape:'html'}">Тема и текст</a></th>
                    <th class="adm-cell-center" style="width: 125px"><a href="{$aSortUrls.status|escape:'html'}">Статус</a></th>
                    <th class="adm-cell-center" style="width: 70px"><a href="{$aSortUrls.attempts|escape:'html'}">Поп.</a></th>
                    <th class="adm-cell-center" style="width: 145px"><a href="{$aSortUrls.created|escape:'html'}">Создано</a></th>
                    <th class="adm-cell-center" style="width: 145px"><a href="{$aSortUrls.run_at|escape:'html'}">Запланировано</a></th>
                    <th class="adm-cell-center" style="width: 145px"><a href="{$aSortUrls.sent|escape:'html'}">Отправлено</a></th>
                    <th style="width: 160px">Ошибка</th>
                </tr>
            </thead>
            <tbody>
                {if $aMails}
                    {foreach from=$aMails item=aMail}
                        <tr>
                            <td class="adm-cell-center">
                                <a href="{router page='admin'}mailqueue/{$aMail.mail_id}/">{$aMail.mail_id}</a>
                            </td>
                            <td class="adm-col-wrap">
                                <a href="mailto:{$aMail.mail_to|escape:'html'}">{$aMail.mail_to|escape:'html'}</a>
                                {if $aMail.mail_to_name}
                                    <div class="adm-muted">{$aMail.mail_to_name|escape:'html'}</div>
                                {/if}
                            </td>
                            <td class="adm-col-title">
                                <a href="{router page='admin'}mailqueue/{$aMail.mail_id}/">{$aMail.mail_subject|default:'(без темы)'|escape:'html'}</a>
                                {if $aMail.body_preview}
                                    <div class="adm-mail-preview">{$aMail.body_preview|strip_tags|truncate:110:'…'|escape:'html'}</div>
                                {/if}
                            </td>
                            <td class="adm-cell-center">
                                <span class="adm-badge {$aMail.status_class|escape:'html'}">{$aMail.status_label|escape:'html'}</span>
                            </td>
                            <td class="adm-cell-center">{$aMail.attempts}</td>
                            <td class="adm-cell-center nowrap">{$aMail.date_created|escape:'html'}</td>
                            <td class="adm-cell-center nowrap">{$aMail.run_at|escape:'html'}</td>
                            <td class="adm-cell-center nowrap">{$aMail.date_sent|default:'—'|escape:'html'}</td>
                            <td class="adm-col-wrap">
                                {if $aMail.last_error}
                                    <span class="adm-mail-error">{$aMail.last_error|truncate:90:'…'|escape:'html'}</span>
                                {else}
                                    <span class="adm-muted">—</span>
                                {/if}
                            </td>
                        </tr>
                    {/foreach}
                {else}
                    <tr><td colspan="9" class="adm-empty">Писем не найдено.</td></tr>
                {/if}
            </tbody>
        </table>
    </div>
    {include file='admin/paging.tpl'}
</div>

{include file='admin/footer.tpl'}
