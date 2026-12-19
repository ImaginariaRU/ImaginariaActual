{include file='admin/header.tpl'}

<div class="adm-card">
    <div class="adm-toolbar">
        <span class="adm-muted">Всего опубликованных топиков: {$iCount}</span>
    </div>
    {include file='admin/paging.tpl'}

    <div class="adm-table-wrap">
        <table class="adm-table adm-table-topics">
            <thead>
                <tr>
                    <th class="adm-cell-center" style="width: 70px">ID</th>
                    <th class="adm-cell-center" style="width: 165px">Дата / время</th>
                    <th style="width: 180px">Автор</th>
                    <th>Название</th>
                    <th class="adm-cell-center" style="width: 85px">Комм.</th>
                    <th class="adm-cell-center" style="width: 90px">Рейтинг</th>
                </tr>
            </thead>
            <tbody>
                {if $aTopics}
                    {foreach from=$aTopics item=oTopic}
                        <tr>
                            <td class="adm-cell-center">{$oTopic->getId()}</td>
                            <td class="adm-cell-center nowrap">{$oTopic->getDateAdd()|escape:'html'}</td>
                            <td>
                                <a href="{router page='admin'}users/{$oTopic->getUserId()}/">{$oTopic->getUser()->getLogin()|default:'—'|escape:'html'}</a>
                            </td>
                            <td class="adm-col-title">
                                <a href="{$oTopic->getUrl()|escape:'html'}" target="_blank" rel="noopener">{$oTopic->getTitle()|escape:'html'}</a>
                            </td>
                            <td class="adm-cell-center nowrap">
                                {$oTopic->getCountComment()}{if $oTopic->getForbidComment()} <span class="adm-mark-no" title="Комментирование запрещено">✗</span>{/if}
                            </td>
                            <td class="adm-cell-center">{$oTopic->getRating()}</td>
                        </tr>
                    {/foreach}
                {else}
                    <tr><td colspan="6" class="adm-empty">Топиков нет.</td></tr>
                {/if}
            </tbody>
        </table>
    </div>
    {include file='admin/paging.tpl'}
</div>

{include file='admin/footer.tpl'}
