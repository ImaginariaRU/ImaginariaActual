{include file='admin/header.tpl'}

<div class="adm-card">
    <div class="adm-toolbar">
        <span class="adm-muted">Всего записей на стене: {$iCount}</span>
    </div>
    {include file='admin/paging.tpl'}

    <div class="adm-table-wrap">
        <table class="adm-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Дата / время</th>
                    <th>Автор</th>
                    <th>Текст</th>
                    <th class="adm-cell-center">Ответов</th>
                </tr>
            </thead>
            <tbody>
                {if $aWallPosts}
                    {foreach from=$aWallPosts item=aPost}
                        <tr>
                            <td>{$aPost.id}</td>
                            <td class="nowrap">{$aPost.date_add|escape:'html'}</td>
                            <td>
                                <a href="{router page='admin'}users/{$aPost.user_id}/">{$aPost.user_login|default:'—'|escape:'html'}</a>
                                {if $aPost.user_id != $aPost.wall_user_id}
                                    <br>на стене<br>
                                    <a href="{router page='admin'}users/{$aPost.wall_user_id}/">{$aPost.wall_user_login|default:'—'|escape:'html'}</a>
                                {/if}
                            </td>
                            <td>
                                <a href="{router page='profile'}{$aPost.wall_user_login|escape:'url'}/wall/" target="_blank" rel="noopener">{$aPost.text|strip_tags|truncate:90:'…'|escape:'html'}</a>
                            </td>
                            <td class="adm-cell-center">{$aPost.count_reply}</td>
                        </tr>
                    {/foreach}
                {else}
                    <tr><td colspan="5" class="adm-empty">Записей нет.</td></tr>
                {/if}
            </tbody>
        </table>
    </div>
    {include file='admin/paging.tpl'}
</div>

{include file='admin/footer.tpl'}
