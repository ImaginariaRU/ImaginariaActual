{include file='admin/header.tpl'}

<div class="adm-card">
    <div class="adm-toolbar">
        <span class="adm-muted">Всего опубликованных топиков: {$iCount}</span>
    </div>
    <div class="adm-table-wrap">
        <table class="adm-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Дата / время</th>
                    <th>Автор</th>
                    <th>Название</th>
                    <th class="adm-cell-center">Комм.</th>
                    <th class="adm-cell-center">Рейтинг</th>
                </tr>
            </thead>
            <tbody>
                {if $aTopics}
                    {foreach from=$aTopics item=oTopic}
                        <tr>
                            <td>{$oTopic->getId()}</td>
                            <td class="nowrap">{$oTopic->getDateAdd()|escape:'html'}</td>
                            <td>
                                <a href="{router page='admin'}users/{$oTopic->getUserId()}/">{$oTopic->getUser()->getLogin()|default:'—'|escape:'html'}</a>
                            </td>
                            <td>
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
