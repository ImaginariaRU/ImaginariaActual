{include file='admin/header.tpl'}

<div class="adm-card">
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
                </tr>
            </thead>
            <tbody>
                {if $aComplaints}
                    {foreach from=$aComplaints item=oComplaint}
                        {assign var="oTopic" value=$oComplaint->getTopic()}
                        {assign var="oUser" value=$oComplaint->getUser()}
                        <tr>
                            <td class="adm-cell-center">{$oComplaint->getId()}</td>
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
                        </tr>
                    {/foreach}
                {else}
                    <tr><td colspan="6" class="adm-empty">Список жалоб пуст.</td></tr>
                {/if}
            </tbody>
        </table>
    </div>
    {include file='admin/paging.tpl'}
</div>

{include file='admin/footer.tpl'}
