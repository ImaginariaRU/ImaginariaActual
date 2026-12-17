{include file='header.tpl'}



<h2 class="page-header">{$aLang.admin_header}</h2>

<ul>
    <li><a href="{router page="admin"}plugins/">{$aLang.admin_list_plugins}</a></li>
    <li><a href="{router page="admin"}userfields/">{$aLang.admin_list_userfields}</a></li>
    {hook run='admin_action_item'}
</ul>

{hook run='admin_action'}



{include file='footer.tpl'}