{include file='admin/header.tpl'}

<div class="adm-card">
    <form method="get" action="{router page='admin'}mailer/" class="adm-filters adm-filters-stacked">
        <div class="adm-filters-row">
            <div class="adm-form-row">
                <label>Получатель</label>
                <input type="text" name="to" class="adm-input" value="{$aFilter.to|escape:'html'}" placeholder="email или имя">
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
            <div class="adm-form-row">
                <label>Тип</label>
                <select name="type" class="adm-select">
                    <option value="">все</option>
                    {foreach from=$aKindOptions item=aKind}
                        <option value="{$aKind.key|escape:'html'}"{if $aFilter.type === $aKind.key} selected{/if}>{$aKind.label|escape:'html'}</option>
                    {/foreach}
                </select>
            </div>
            <div class="adm-filters-actions">
                <a href="{router page='admin'}mailer/" class="adm-btn">Сбросить</a>
                <button type="submit" class="adm-btn adm-btn-primary">Найти</button>
            </div>
        </div>
        <input type="hidden" name="sort" value="{$sSort|escape:'html'}">
        <input type="hidden" name="order" value="{$sOrder|escape:'html'}">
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
                    <th style="width: 220px"><a href="{$aSortUrls.to|escape:'html'}">Получатель</a></th>
                    <th style="width: 240px">Тип</th>
                    <th class="adm-cell-center" style="width: 260px"><a href="{$aSortUrls.status|escape:'html'}">Статус</a></th>
                    <th class="adm-cell-center" style="width: 90px"><a href="{$aSortUrls.attempts|escape:'html'}">Попытки</a></th>
                </tr>
            </thead>
            <tbody>
                {if $aMails}
                    {foreach from=$aMails item=aMail}
                        <tr>
                            <td class="adm-cell-center">
                                <a href="{router page='admin'}mailer/{$aMail.mail_id}/">{$aMail.mail_id}</a>
                            </td>
                            <td class="adm-col-wrap">
                                <a href="mailto:{$aMail.mail_to|escape:'html'}">{$aMail.mail_to|escape:'html'}</a>
                                {if $aMail.mail_to_name}
                                    <div class="adm-muted">{$aMail.mail_to_name|escape:'html'}</div>
                                {/if}
                            </td>
                            <td class="adm-col-wrap">{$aMail.kind_label|escape:'html'}</td>
                            <td class="adm-cell-center">
                                <span class="adm-mail-when adm-mail-when-{$aMail.when_kind|escape:'html'}" title="{$aMail.when_label|escape:'html'}">
                                    {if $aMail.when_kind == 'sent'}
                                        <svg viewBox="0 0 16 16" aria-hidden="true"><path fill="currentColor" d="M8 1.5a6.5 6.5 0 1 0 0 13 6.5 6.5 0 0 0 0-13zm3.03 4.47a.75.75 0 0 0-1.06 0L7.25 8.69 6.03 7.47a.75.75 0 0 0-1.06 1.06l1.75 1.75a.75.75 0 0 0 1.06 0l3.25-3.25a.75.75 0 0 0 0-1.06z"/></svg>
                                    {elseif $aMail.when_kind == 'failed'}
                                        <svg viewBox="0 0 16 16" aria-hidden="true"><path fill="currentColor" d="M8 1.5a6.5 6.5 0 1 0 0 13 6.5 6.5 0 0 0 0-13zm0 3.25a.75.75 0 0 1 .75.75v2.75a.75.75 0 0 1-1.5 0V5.5A.75.75 0 0 1 8 4.75zm0 6a.9.9 0 1 1 0 1.8.9.9 0 0 1 0-1.8z"/></svg>
                                    {elseif $aMail.when_kind == 'cancelled'}
                                        <svg viewBox="0 0 16 16" aria-hidden="true"><path fill="currentColor" d="M8 1.5a6.5 6.5 0 1 0 0 13 6.5 6.5 0 0 0 0-13zm-2.75 5.75h5.5a.75.75 0 0 1 0 1.5h-5.5a.75.75 0 0 1 0-1.5z"/></svg>
                                    {else}
                                        <svg viewBox="0 0 16 16" aria-hidden="true"><circle cx="8" cy="8" r="6.25" fill="none" stroke="currentColor" stroke-width="1.5"/><path fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" d="M8 4.5V8l2.25 1.5"/></svg>
                                    {/if}
                                    <span class="adm-nowrap">{$aMail.when_value|default:'—'|escape:'html'}</span>
                                </span>
                                {if $aMail.last_error}
                                    <button type="button" class="adm-mail-error-trigger js-mail-error" data-error="{$aMail.last_error|escape:'html'}" title="Показать ошибку">!</button>
                                {/if}
                            </td>
                            <td class="adm-cell-center">{$aMail.attempts}</td>
                        </tr>
                    {/foreach}
                {else}
                    <tr><td colspan="5" class="adm-empty">Писем не найдено.</td></tr>
                {/if}
            </tbody>
        </table>
    </div>
    {include file='admin/paging.tpl'}
</div>

<dialog id="mail-error-dialog" class="adm-dialog">
    <div class="adm-dialog-head">
        <strong>Ошибка отправки</strong>
        <button type="button" class="adm-dialog-close" data-mail-error-close aria-label="Закрыть">×</button>
    </div>
    <pre id="mail-error-text" class="adm-dialog-body"></pre>
</dialog>
<script>
(function () {
    var dialog = document.getElementById('mail-error-dialog');
    var text = document.getElementById('mail-error-text');
    if (!dialog || !text) {
        return;
    }
    function closeDialog() {
        if (typeof dialog.close === 'function') {
            dialog.close();
        } else {
            dialog.removeAttribute('open');
        }
    }
    document.addEventListener('click', function (e) {
        var trigger = e.target.closest ? e.target.closest('.js-mail-error') : null;
        if (trigger) {
            e.preventDefault();
            text.textContent = trigger.getAttribute('data-error') || '';
            if (typeof dialog.showModal === 'function') {
                dialog.showModal();
            } else {
                dialog.setAttribute('open', '');
            }
            return;
        }
        if (e.target.closest ? e.target.closest('[data-mail-error-close]') : null) {
            closeDialog();
            return;
        }
        if (e.target === dialog) {
            closeDialog();
        }
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && dialog.hasAttribute('open')) {
            closeDialog();
        }
    });
})();
</script>
{include file='admin/footer.tpl'}
