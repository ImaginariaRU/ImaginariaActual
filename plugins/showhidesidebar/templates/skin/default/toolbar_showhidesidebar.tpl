<section class="toolbar-showhide-sidebar" data-speed="{$oConfig->get('plugin.showhidesidebar.speed')}" data-direction="{$oConfig->get('plugin.showhidesidebar.direction')}">
    <a href="#" id="show-sidebar"
       title="{$aLang.plugin.showhidesidebar.show}"{if $smarty.cookies.shs} style="display: block"{/if}></a>
    <a href="#" id="hide-sidebar"
       title="{$aLang.plugin.showhidesidebar.hide}"{if $smarty.cookies.shs} style="display: none"{/if}></a>
</section>
