{assign var="noSidebar" value=true}
{include file='header.tpl'}

<style>
.ls-search-page { margin-bottom: 30px; }
.ls-search-form {
    padding: 16px 18px;
    margin-bottom: 20px;
    background: #f8fbfe;
    border-radius: 5px;
}
.ls-search-line {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 10px;
}
.ls-search-line + .ls-search-line { margin-top: 12px; }
.ls-search-input {
    flex: 1 1 320px;
    min-width: 220px;
    padding: 7px 10px;
    border: 1px solid #c7d2df;
    border-radius: 4px;
    background: #fff;
    font: inherit;
    box-sizing: border-box;
}
.ls-search-limit {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    white-space: nowrap;
    color: #596273;
}
.ls-search-limit input {
    width: 80px;
    padding: 7px 8px;
    border: 1px solid #c7d2df;
    border-radius: 4px;
    background: #fff;
    font: inherit;
    box-sizing: border-box;
}
.ls-search-targets { color: #596273; }
.ls-search-targets label {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    cursor: pointer;
}
.ls-search-submit {
    padding: 4px 10px;
    border: 1px solid #4a90d9;
    border-radius: 4px;
    background: #5aa2e8;
    color: #fff;
    font: inherit;
    font-size: 13px;
    line-height: 1.3;
    cursor: pointer;
}
.ls-search-submit:hover { background: #4690d9; }
.ls-search-targets .ls-search-submit { margin-left: auto; }
.ls-search-section { margin-bottom: 28px; }
.ls-search-section h3 {
    margin: 0 0 10px;
    font-size: 16px;
    font-family: Verdana, sans-serif;
}
.ls-search-table {
    width: 100%;
    border-collapse: collapse;
    background: #fff;
    border: 1px solid #dbe3ec;
}
.ls-search-table th,
.ls-search-table td {
    padding: 9px 10px;
    border: 1px solid #dbe3ec;
    text-align: left;
    vertical-align: top;
}
.ls-search-table th {
    background: #f3f7fb;
    color: #596273;
    font-size: 12px;
    text-transform: uppercase;
    letter-spacing: .02em;
}
.ls-search-table td { line-height: 1.5; }
.ls-search-date { white-space: nowrap; color: #596273; }
.ls-search-avatar { width: 32px; height: 32px; display: block; }
.ls-search-title { font-weight: 700; }
.ls-search-text { word-break: break-word; }
.ls-search-empty { color: #7b8494; }
.ls-search-page .searched-item {
    background: #fff1a8;
    padding: 0 1px;
}
@media (max-width: 700px) {
    .ls-search-table { display: block; overflow-x: auto; }
}
</style>

<div class="ls-search-page">
    <h2 class="page-header">{$aLang.search}</h2>

    <form method="get" action="{router page='search'}" class="ls-search-form">
        <div class="ls-search-line">
            <input type="text" name="q" value="{$sQuery|escape:'html'}" placeholder="искать..." maxlength="255" class="ls-search-input">
            <label class="ls-search-limit">
                Limit:
                <input type="number" name="limit" value="{$iLimit}" min="1" max="500">
            </label>
        </div>
        <div class="ls-search-line ls-search-targets">
            <span>{$aLang.search_in}</span>
            <label><input type="checkbox" name="in_topics" value="1"{if $bInTopics} checked{/if}> {$aLang.search_in_topics}</label>
            <label><input type="checkbox" name="in_comments" value="1"{if $bInComments} checked{/if}> {$aLang.search_in_comments}</label>
            <button type="submit" class="ls-search-submit">{$aLang.search_go}</button>
        </div>
    </form>

    {if $bSearched}
        {if $bInTopics}
            <section class="ls-search-section">
                <h3>Найдено {$iSearchTopicsCount} {$aLang.search_results_count_topics}:</h3>
                {if $aSearchTopics}
                    <table class="ls-search-table">
                        <thead>
                            <tr>
                                <th style="width:110px">Дата/время</th>
                                <th style="width:150px">Автор</th>
                                <th style="width:28%">Заголовок</th>
                                <th>Текст</th>
                            </tr>
                        </thead>
                        <tbody>
                            {foreach from=$aSearchTopics item=aRow}
                                <tr>
                                    <td class="ls-search-date">
                                        {$aRow.cdate_time|escape:'html'}<br>
                                        {$aRow.cdate_date|escape:'html'}
                                    </td>
                                    <td>
                                        <a href="{router page='profile'}{$aRow.user_login|escape:'url'}/created/topics/">{$aRow.user_login|escape:'html'}</a>
                                    </td>
                                    <td class="ls-search-title">
                                        {if $aRow.topic_url}
                                            <a href="{$aRow.topic_url|escape:'html'}">{$aRow.topic_title_html}</a>
                                        {else}
                                            {$aRow.topic_title_html}
                                        {/if}
                                    </td>
                                    <td class="ls-search-text">{$aRow.topic_text_html}</td>
                                </tr>
                            {/foreach}
                        </tbody>
                    </table>
                {else}
                    <p class="ls-search-empty">{$aLang.search_results_empty}</p>
                {/if}
            </section>
        {/if}

        {if $bInComments}
            <section class="ls-search-section">
                <h3>Найдено {$iSearchCommentsCount} {$aLang.search_results_count_comments}:</h3>
                {if $aSearchComments}
                    <table class="ls-search-table">
                        <thead>
                            <tr>
                                <th style="width:50px"></th>
                                <th style="width:150px">Автор</th>
                                <th style="width:170px">Дата</th>
                                <th>Текст</th>
                            </tr>
                        </thead>
                        <tbody>
                            {foreach from=$aSearchComments item=aRow}
                                <tr>
                                    <td>
                                        {if $aRow.user_profile_avatar}
                                            <img src="{$aRow.user_profile_avatar|escape:'html'}" alt="{$aRow.user_login|escape:'html'}" class="ls-search-avatar">
                                        {/if}
                                    </td>
                                    <td>
                                        <a href="{router page='profile'}{$aRow.user_login|escape:'url'}/created/topics/">{$aRow.user_login|escape:'html'}</a>
                                    </td>
                                    <td class="ls-search-date">
                                        {if $aRow.comment_url}
                                            <a href="{$aRow.comment_url|escape:'html'}">{$aRow.cdate|escape:'html'}</a>
                                        {else}
                                            {$aRow.cdate|escape:'html'}
                                        {/if}
                                    </td>
                                    <td class="ls-search-text">{$aRow.comment_text_html}</td>
                                </tr>
                            {/foreach}
                        </tbody>
                    </table>
                {else}
                    <p class="ls-search-empty">{$aLang.search_results_empty}</p>
                {/if}
            </section>
        {/if}
    {/if}
</div>

{include file='footer.tpl'}
