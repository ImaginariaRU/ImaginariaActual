{extends file='index.tpl'}

{block name="content"}
    <h3>
        {lang key='mblog_categories'}
        {if $aParams.0=='new'}
            &rarr; {lang key='adm_pages_new'}
        {elseif $aParams.0=='edit'}
            &rarr; {lang key='page_edit'} "{$oPageEdit->getTitle()}"
        {elseif $aParams.0=='options'}
            &rarr; {lang key='adm_pages_options'}
        {/if}
    </h3>
    {if $include_tpl}
        {include file="$include_tpl"}
    {else}
        {include file="$sTemplatePathAction/table_pages.tpl"}
        {include file="$sTemplatePath/inc.paging.tpl"}
    {/if}


{/block}
