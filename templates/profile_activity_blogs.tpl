{if $aActivityBlogs}
    {if $bTableLayout}
        <tr class="profile-activity-blogs">
            <td class="cell-label">{$aLang.profile_activity_blogs}:</td>
            <td>
                <strong>
                    {foreach from=$aActivityBlogs item=aActivityBlog name=activity_blogs}{strip}
                        {assign var="oBlog" value=$aActivityBlog.blog}
                        <a href="{$oBlog->getUrlFull()}">{$oBlog->getTitle()|escape:'html'}</a><sup title="{$aLang.profile_activity_blogs_topics}">{$aActivityBlog.count}</sup>{if !$smarty.foreach.activity_blogs.last}, {/if}
                    {/strip}{/foreach}
                </strong>
            </td>
        </tr>
    {else}
        <li class="profile-activity-blogs">
            <span>{$aLang.profile_activity_blogs}:</span>
            <strong>
                {foreach from=$aActivityBlogs item=aActivityBlog name=activity_blogs}{strip}
                    {assign var="oBlog" value=$aActivityBlog.blog}
                    <a href="{$oBlog->getUrlFull()}">{$oBlog->getTitle()|escape:'html'}</a><sup title="{$aLang.profile_activity_blogs_topics}">{$aActivityBlog.count}</sup>{if !$smarty.foreach.activity_blogs.last}, {/if}
                {/strip}{/foreach}
            </strong>
        </li>
    {/if}
{/if}
