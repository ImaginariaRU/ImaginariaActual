{include file='admin/header.tpl'}

<div class="adm-card">
    <div class="adm-tabs">
        <a class="adm-tab{if $sType == 'all'} is-active{/if}" href="{router page='admin'}blogs/?type=all">Все <span class="adm-badge">{$iBlogsTotal}</span></a>
        {foreach from=$aTypeCounts key=sBlogType item=iTypeCount}
            <a class="adm-tab{if $sType == $sBlogType} is-active{/if}" href="{router page='admin'}blogs/?type={$sBlogType|escape:'url'}">{$sBlogType|escape:'html'} <span class="adm-badge">{$iTypeCount}</span></a>
        {/foreach}
    </div>

    <div class="adm-toolbar">
        <span class="adm-muted">Найдено: {$iCount}</span>
    </div>

    <div class="adm-table-wrap">
        <table class="adm-table">
            <thead>
                <tr>
                    <th><a href="{$aSortUrls.id|escape:'html'}">ID</a></th>
                    <th><a href="{$aSortUrls.owner|escape:'html'}">Владелец</a></th>
                    <th><a href="{$aSortUrls.title|escape:'html'}">Название</a></th>
                    <th><a href="{$aSortUrls.date|escape:'html'}">Дата</a></th>
                    <th><a href="{$aSortUrls.type|escape:'html'}">Тип</a></th>
                    <th><a href="{$aSortUrls.users|escape:'html'}">Участники</a></th>
                    <th><a href="{$aSortUrls.votes|escape:'html'}">Голоса</a></th>
                    <th><a href="{$aSortUrls.rating|escape:'html'}">Рейтинг</a></th>
                    <th><a href="{$aSortUrls.topics|escape:'html'}">Топики</a></th>
                    <th>Действия</th>
                </tr>
            </thead>
            <tbody>
                {if $aBlogs}
                    {foreach from=$aBlogs item=aBlog}
                        <tr>
                            <td>{$aBlog.blog_id}</td>
                            <td><a href="{router page='admin'}users/{$aBlog.user_owner_id}/">{$aBlog.user_login|escape:'html'}</a></td>
                            <td>
                                {if $aBlog.blog_type == 'personal'}
                                    {$aBlog.blog_title|escape:'html'}
                                {else}
                                    <a href="{router page='blog'}{$aBlog.blog_url|escape:'url'}/">{$aBlog.blog_title|escape:'html'}</a>
                                {/if}
                            </td>
                            <td class="nowrap">{$aBlog.blog_date_add|escape:'html'}</td>
                            <td>{$aBlog.blog_type|escape:'html'}</td>
                            <td>{$aBlog.blog_count_user}</td>
                            <td>{$aBlog.blog_count_vote}</td>
                            <td>{$aBlog.blog_rating}</td>
                            <td>{$aBlog.blog_count_topic}</td>
                            <td class="nowrap">
                                {if $aBlog.blog_type != 'personal'}
                                    <a href="{router page='blog'}edit/{$aBlog.blog_id}/" class="adm-btn adm-btn-sm">Редактировать</a>
                                {/if}
                                <form method="post" action="{router page='admin'}blogs/" class="adm-inline-form" data-confirm="Удалить блог «{$aBlog.blog_title|escape:'html'}» вместе с топиками?">
                                    <input type="hidden" name="security_ls_key" value="{$LIVESTREET_SECURITY_KEY}">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="blog_id" value="{$aBlog.blog_id}">
                                    <input type="hidden" name="type" value="{$sType|escape:'html'}">
                                    <button type="submit" class="adm-btn adm-btn-sm adm-btn-danger">Удалить</button>
                                </form>
                            </td>
                        </tr>
                    {/foreach}
                {else}
                    <tr><td colspan="10" class="adm-empty">Блогов не найдено.</td></tr>
                {/if}
            </tbody>
        </table>
    </div>
    {include file='admin/paging.tpl'}
</div>

{include file='admin/footer.tpl'}
