{include file='admin/header.tpl'}

<div class="adm-card">
    <form method="get" action="{router page='admin'}topics/" class="adm-filters" id="topics-filter-form">
        <div class="adm-form-row">
            <label for="filter_topic_id">ID поста</label>
            <input type="number" id="filter_topic_id" name="topic_id" class="adm-input" min="1" value="{$aFilter.topic_id|escape:'html'}">
        </div>
        <div class="adm-form-row">
            <label for="filter_topic_author">Автор</label>
            <input type="text" id="filter_topic_author" name="author" class="adm-input" placeholder="логин или имя" value="{$aFilter.author|escape:'html'}">
        </div>
        <div class="adm-filters-actions">
            <a href="{router page='admin'}topics/" class="adm-btn">Сбросить</a>
            <button type="submit" class="adm-btn adm-btn-primary">Найти</button>
        </div>
    </form>
</div>

<div class="adm-card">
    <div class="adm-toolbar">
        <span class="adm-muted">{if $aFilter.topic_id or $aFilter.author}Найдено:{else}Всего опубликованных топиков:{/if} {$iCount}</span>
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
