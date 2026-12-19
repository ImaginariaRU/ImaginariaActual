{include file='admin/header.tpl'}

<div class="adm-card">
    <div class="adm-tabs">
        <a class="adm-tab{if $sType == 'all'} is-active{/if}" href="{router page='admin'}blogs/?type=all{if !$bNonEmpty}&nonempty=0{/if}">Все <span class="adm-badge">{$iBlogsTotal}</span></a>
        {foreach from=$aTypeCounts key=sBlogType item=iTypeCount}
            <a class="adm-tab{if $sType == $sBlogType} is-active{/if}" href="{router page='admin'}blogs/?type={$sBlogType|escape:'url'}{if !$bNonEmpty}&nonempty=0{/if}">{$sBlogType|escape:'html'} <span class="adm-badge">{$iTypeCount}</span></a>
        {/foreach}
    </div>

    <form method="get" action="{router page='admin'}blogs/" class="adm-toolbar">
        <input type="hidden" name="type" value="{$sType|escape:'html'}">
        <input type="hidden" name="sort" value="{$sSort|escape:'html'}">
        <input type="hidden" name="order" value="{$sOrder|escape:'html'}">
        <input type="hidden" name="nonempty" value="0">
        <label style="font-weight:600;cursor:pointer">
            <input type="checkbox" name="nonempty" value="1"{if $bNonEmpty} checked{/if}> Непустые
        </label>
        <button type="submit" class="adm-btn">Применить</button>
        <span class="adm-muted">Найдено: {$iCount}</span>
    </form>

    {include file='admin/paging.tpl'}

    <div class="adm-table-wrap">
        <table class="adm-table adm-table-blogs">
            <thead>
                <tr>
                    <th class="adm-cell-center" style="width: 65px"><a href="{$aSortUrls.id|escape:'html'}">ID</a></th>
                    <th style="width: 160px"><a href="{$aSortUrls.owner|escape:'html'}">Владелец</a></th>
                    <th><a href="{$aSortUrls.title|escape:'html'}">Название</a></th>
                    <th class="adm-cell-center" style="width: 165px"><a href="{$aSortUrls.last_post|escape:'html'}">Последний пост</a></th>
                    <th class="adm-cell-center" style="width: 85px"><a href="{$aSortUrls.type|escape:'html'}">Тип</a></th>
                    <th class="adm-cell-center" style="width: 105px"><a href="{$aSortUrls.users|escape:'html'}">Участники</a></th>
                    <th class="adm-cell-center" style="width: 80px"><a href="{$aSortUrls.votes|escape:'html'}">Голоса</a></th>
                    <th class="adm-cell-center" style="width: 85px"><a href="{$aSortUrls.rating|escape:'html'}">Рейтинг</a></th>
                    <th class="adm-cell-center" style="width: 80px"><a href="{$aSortUrls.topics|escape:'html'}">Топики</a></th>
                </tr>
            </thead>
            <tbody>
                {if $aBlogs}
                    {foreach from=$aBlogs item=aBlog}
                        <tr>
                            <td class="adm-cell-center">{$aBlog.blog_id}</td>
                            <td><a href="{router page='admin'}users/{$aBlog.user_owner_id}/">{$aBlog.user_login|escape:'html'}</a></td>
                            <td class="adm-col-title">
                                {if $aBlog.blog_type == 'personal'}
                                    <a href="{router page='profile'}{$aBlog.user_login|escape:'url'}/created/topics/">{$aBlog.blog_title|escape:'html'}</a>
                                {else}
                                    <a href="{router page='blog'}{$aBlog.blog_url|escape:'url'}/">{$aBlog.blog_title|escape:'html'}</a>
                                {/if}
                            </td>
                            <td class="adm-cell-center nowrap">{$aBlog.blog_last_topic_date|default:'—'|escape:'html'}</td>
                            <td class="adm-cell-center">{$aBlog.blog_type|escape:'html'}</td>
                            <td class="adm-cell-center">{if $aBlog.blog_type != 'personal'}{$aBlog.blog_count_user}{/if}</td>
                            <td class="adm-cell-center">{if $aBlog.blog_type != 'personal'}{$aBlog.blog_count_vote}{/if}</td>
                            <td class="adm-cell-center">{if $aBlog.blog_type != 'personal'}{$aBlog.blog_rating}{/if}</td>
                            <td class="adm-cell-center">{$aBlog.blog_topic_count}</td>
                        </tr>
                    {/foreach}
                {else}
                    <tr><td colspan="9" class="adm-empty">Блогов не найдено.</td></tr>
                {/if}
            </tbody>
        </table>
    </div>
    {include file='admin/paging.tpl'}
</div>

{include file='admin/footer.tpl'}
