{extends file='index.tpl'}

{block name="content"}
    <h3>{lang key='adm_menu_additional_item'}</h3>
    <ul class="nav nav-list">
        <li><a href="{router page="admin"}userfields/">{$aLang.admin_list_userfields}</a></li>
        {hook run='admin_action_item'}
    </ul>
    <br/>
    <div class="nav nav-list">
        {hook run='admin_action'}
    </div>
{/block}

