{include file='admin/header.tpl'}

<div class="adm-card">
    <div class="adm-actions" style="margin-bottom:14px">
        <a href="{router page='admin'}mailer/" class="adm-btn">← К очереди писем</a>
    </div>
    <h2>Письмо #{$oMail->getMailId()}</h2>

    <div class="adm-table-wrap">
        <table class="adm-table">
            <tbody>
                <tr>
                    <th style="width:220px">Статус</th>
                    <td><span class="adm-badge {$sMailStatusClass|escape:'html'}">{$sMailStatusLabel|escape:'html'}</span></td>
                </tr>
                <tr>
                    <th>Получатель</th>
                    <td>
                        {$oMail->getMailTo()|escape:'html'}
                        {if $oMail->getMailToName()}
                            <span class="adm-muted">({$oMail->getMailToName()|escape:'html'})</span>
                        {/if}
                    </td>
                </tr>
                <tr>
                    <th>Тема</th>
                    <td>{$oMail->getMailSubject()|default:'(без темы)'|escape:'html'}</td>
                </tr>
                <tr>
                    <th>Тип письма</th>
                    <td>{$sMailKindLabel|escape:'html'}</td>
                </tr>
                <tr>
                    <th>Формат</th>
                    <td>{if $oMail->getMailIsHtml()}HTML{else}текст{/if}</td>
                </tr>
                <tr>
                    <th>Создано</th>
                    <td>{$oMail->getDateCreated()|escape:'html'}</td>
                </tr>
                <tr>
                    <th>Обновлено</th>
                    <td>{$oMail->getDateUpdated()|escape:'html'}</td>
                </tr>
                <tr>
                    <th>Запланировано</th>
                    <td>{$oMail->getRunAt()|escape:'html'}</td>
                </tr>
                <tr>
                    <th>Отправлено</th>
                    <td>{$oMail->getDateSent()|default:'—'|escape:'html'}</td>
                </tr>
                <tr>
                    <th>Попыток</th>
                    <td>{$oMail->getAttempts()}</td>
                </tr>
                <tr>
                    <th>Заблокировано до</th>
                    <td>{$oMail->getLockedAt()|default:'—'|escape:'html'}</td>
                </tr>
                <tr>
                    <th>Последняя ошибка</th>
                    <td>
                        {if $oMail->getLastError()}
                            <pre class="adm-mail-error" style="white-space:pre-wrap;margin:0">{$oMail->getLastError()|escape:'html'}</pre>
                        {else}
                            <span class="adm-muted">—</span>
                        {/if}
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<div class="adm-card">
    <h2>Текст письма</h2>
    <textarea class="adm-code-textarea adm-mail-body" readonly>{$oMail->getMailBody()|escape:'html'}</textarea>
</div>

{include file='admin/footer.tpl'}
