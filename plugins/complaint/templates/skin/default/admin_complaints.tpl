{include file='admin/header.tpl'}

<div class="adm-card">
    <form method="post" action="{router page='admin'}complaints/" id="complaints-bulk-form">
        <input type="hidden" name="security_ls_key" value="{$LIVESTREET_SECURITY_KEY}">
        <input type="hidden" name="page" value="{$iPage|default:1}">

        <div class="adm-toolbar" style="justify-content: flex-end;">
            <button type="submit" name="action" value="delete_topic" class="adm-btn adm-btn-danger" data-confirm="Удалить топики выбранных жалоб?">Удалить топик</button>
            <button type="submit" name="action" value="delete_complaint" class="adm-btn adm-btn-danger" data-confirm="Удалить выбранные жалобы?">Удалить жалобу</button>
            <button type="submit" name="action" value="viewed" class="adm-btn" data-confirm="Пометить выбранные жалобы как учтённые?">Учтено</button>
        </div>

        <div class="adm-toolbar">
            <span class="adm-muted">Всего жалоб: {$iCount}</span>
        </div>
        {include file='admin/paging.tpl'}

        <div class="adm-table-wrap">
            <table class="adm-table adm-table-complaints">
                <thead>
                    <tr>
                        <th class="adm-cell-center" style="width: 65px">ID</th>
                        <th style="width: 160px">Дата / время</th>
                        <th style="width: 170px">От пользователя</th>
                        <th>Текст жалобы</th>
                        <th>Топик</th>
                        <th style="width: 170px">Автор топика</th>
                        <th class="adm-checkbox-col" style="width: 40px"><label class="adm-checkbox-hit"><input type="checkbox" data-check-all="complaints-bulk-form"></label></th>
                    </tr>
                </thead>
                <tbody>
                    {if $aComplaints}
                        {foreach from=$aComplaints item=oComplaint}
                            {assign var="oTopic" value=$oComplaint->getTopic()}
                            {assign var="oUser" value=$oComplaint->getUser()}
                            <tr>
                                <td class="adm-cell-center">
                                    {$oComplaint->getId()}
                                    {if $oComplaint->getStatus()}
                                        <div><span class="adm-badge adm-badge-success">учтено</span></div>
                                    {/if}
                                </td>
                                <td class="nowrap">{$oComplaint->getDateAdd()|escape:'html'}</td>
                                <td>
                                    {if $oUser}
                                        <a href="{router page='admin'}users/{$oUser->getId()}/">{$oUser->getLogin()|escape:'html'}</a>
                                    {else}
                                        <span class="adm-muted">Пользователь удалён</span>
                                    {/if}
                                </td>
                                <td class="adm-col-wrap">{$oComplaint->getText()|escape:'html'}</td>
                                <td class="adm-col-wrap">
                                    {if $oTopic}
                                        <a href="{$oTopic->getUrl()|escape:'html'}" target="_blank" rel="noopener">{$oTopic->getTitle()|escape:'html'}</a>
                                    {else}
                                        <span class="adm-muted">Топик удалён</span>
                                    {/if}
                                </td>
                                <td>
                                    {if $oTopic}
                                        {assign var="oTopicUser" value=$oTopic->getUser()}
                                        {if $oTopicUser}
                                            <a href="{router page='admin'}users/{$oTopicUser->getId()}/">{$oTopicUser->getLogin()|escape:'html'}</a>
                                        {else}
                                            <span class="adm-muted">Пользователь удалён</span>
                                        {/if}
                                    {else}
                                        <span class="adm-muted">—</span>
                                    {/if}
                                </td>
                                <td class="adm-checkbox-col">
                                    <label class="adm-checkbox-hit"><input type="checkbox" name="ids[]" value="{$oComplaint->getId()}"></label>
                                </td>
                            </tr>
                        {/foreach}
                    {else}
                        <tr><td colspan="7" class="adm-empty">Список жалоб пуст.</td></tr>
                    {/if}
                </tbody>
            </table>
        </div>
        {include file='admin/paging.tpl'}
    </form>
</div>

{include file='admin/footer.tpl'}
