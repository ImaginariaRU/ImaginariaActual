{include file='admin/header.tpl'}

<div class="adm-card">
    <div class="adm-actions" style="margin-bottom:14px">
        <a href="{router page='admin'}pages/" class="adm-btn">← К списку страниц</a>
    </div>
    <h2>{if $oPageEdit}Редактирование страницы «{$oPageEdit->getTitle()|escape:'html'}»{else}Новая страница{/if}</h2>

    <form method="post" action="{if $oPageEdit}{router page='admin'}pages/edit/{$oPageEdit->getId()}/{else}{router page='admin'}pages/new/{/if}">
        <input type="hidden" name="security_ls_key" value="{$LIVESTREET_SECURITY_KEY}">
        <input type="hidden" name="action" value="save">
        {if $oPageEdit}<input type="hidden" name="page_id" value="{$oPageEdit->getId()}">{/if}

        <div class="adm-form-row">
            <label for="page_title">Название</label>
            <input type="text" id="page_title" name="page_title" class="adm-input" maxlength="200" value="{if $oPageEdit}{$oPageEdit->getTitle()|escape:'html'}{/if}" required>
        </div>
        <div class="adm-form-row">
            <label for="page_url">URL</label>
            <input type="text" id="page_url" name="page_url" class="adm-input" maxlength="50" value="{if $oPageEdit}{$oPageEdit->getUrl()|escape:'html'}{/if}" required>
            <div class="adm-muted">Латиница, цифры, «-», «_». Полный URL: /page/URL/</div>
        </div>
        <div class="adm-form-row">
            <label for="page_pid">Вложить в</label>
            <select id="page_pid" name="page_pid" class="adm-select">
                <option value="0">— корень —</option>
                {foreach from=$aPages item=oPage}
                    {if !$oPageEdit || $oPage->getId() != $oPageEdit->getId()}
                        <option value="{$oPage->getId()}"{if $oPageEdit && $oPageEdit->getPid() == $oPage->getId()} selected{/if}>{$oPage->getTitle()|escape:'html'} (/{$oPage->getUrlFull()|escape:'html'}/)</option>
                    {/if}
                {/foreach}
            </select>
        </div>
        <div class="adm-form-row">
            <label for="page_text">Текст</label>
            <textarea id="page_text" name="page_text" class="adm-textarea" style="min-height:300px" required>{if $oPageEdit}{$oPageEdit->getText()|escape:'html'}{/if}</textarea>
        </div>
        <div class="adm-form-row">
            <label for="page_seo_keywords">SEO keywords</label>
            <input type="text" id="page_seo_keywords" name="page_seo_keywords" class="adm-input" value="{if $oPageEdit}{$oPageEdit->getSeoKeywords()|escape:'html'}{/if}">
        </div>
        <div class="adm-form-row">
            <label for="page_seo_description">SEO description</label>
            <input type="text" id="page_seo_description" name="page_seo_description" class="adm-input" value="{if $oPageEdit}{$oPageEdit->getSeoDescription()|escape:'html'}{/if}">
        </div>
        <div class="adm-form-row">
            <label for="page_sort">Сортировка</label>
            <input type="number" id="page_sort" name="page_sort" class="adm-input" style="max-width:120px" value="{if $oPageEdit}{$oPageEdit->getSort()}{/if}">
        </div>
        <div class="adm-form-row">
            <label><input type="checkbox" name="page_active" value="1"{if !$oPageEdit || $oPageEdit->getActive()} checked{/if}> показывать страницу</label>
            <label><input type="checkbox" name="page_main" value="1"{if $oPageEdit && $oPageEdit->getMain()} checked{/if}> отображать в главном меню</label>
            <label><input type="checkbox" name="page_auto_br" value="1"{if !$oPageEdit || $oPageEdit->getAutoBr()} checked{/if}> автоматические переносы строк</label>
        </div>
        <div class="adm-actions">
            <button type="submit" class="adm-btn adm-btn-primary">Сохранить</button>
            <a href="{router page='admin'}pages/" class="adm-btn">Отмена</a>
        </div>
    </form>
</div>

{include file='admin/footer.tpl'}
