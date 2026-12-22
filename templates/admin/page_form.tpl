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
        {assign var="bPageExternal" value=false}
        {if $oPageEdit && $oPageEdit->getUrlExternal()}{assign var="bPageExternal" value=true}{/if}
        <div class="adm-form-row">
            <label for="page_external"><input type="checkbox" id="page_external" name="page_external" value="1"{if $bPageExternal} checked{/if}> внешняя ссылка</label>
        </div>
        <div class="adm-form-row js-page-external"{if !$bPageExternal} style="display:none"{/if}>
            <label for="page_url_external">Внешняя ссылка</label>
            <input type="text" id="page_url_external" name="page_url_external" class="adm-input" maxlength="255" placeholder="https://example.com/" value="{if $oPageEdit}{$oPageEdit->getUrlExternal()|escape:'html'}{/if}"{if $bPageExternal} required{/if}>
            <div class="adm-muted">Полный URL, начинающийся с http:// или https://. Пункт меню будет вести на этот адрес.</div>
        </div>
        <div class="adm-form-row js-page-internal"{if $bPageExternal} style="display:none"{/if}>
            <label for="page_url">URL</label>
            <input type="text" id="page_url" name="page_url" class="adm-input" maxlength="50" value="{if $oPageEdit}{$oPageEdit->getUrl()|escape:'html'}{/if}"{if !$bPageExternal} required{/if}>
            <div class="adm-muted">Латиница, цифры, «-», «_». Полный URL: /page/URL/</div>
        </div>
        <div class="adm-form-row js-page-internal"{if $bPageExternal} style="display:none"{/if}>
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
        <div class="adm-form-row js-page-internal"{if $bPageExternal} style="display:none"{/if}>
            <label for="page_text">Текст</label>
            <textarea id="page_text" name="page_text" class="adm-textarea" style="min-height:300px"{if !$bPageExternal} required{/if}>{if $oPageEdit}{$oPageEdit->getText()|escape:'html'}{/if}</textarea>
        </div>
        <div class="adm-form-row js-page-internal"{if $bPageExternal} style="display:none"{/if}>
            <label for="page_seo_keywords">SEO keywords</label>
            <input type="text" id="page_seo_keywords" name="page_seo_keywords" class="adm-input" value="{if $oPageEdit}{$oPageEdit->getSeoKeywords()|escape:'html'}{/if}">
        </div>
        <div class="adm-form-row js-page-internal"{if $bPageExternal} style="display:none"{/if}>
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
            <label class="js-page-internal"{if $bPageExternal} style="display:none"{/if}><input type="checkbox" name="page_auto_br" value="1"{if !$oPageEdit || $oPageEdit->getAutoBr()} checked{/if}> автоматические переносы строк</label>
        </div>
        <div class="adm-actions">
            <button type="submit" class="adm-btn adm-btn-primary">Сохранить</button>
            <a href="{router page='admin'}pages/" class="adm-btn">Отмена</a>
        </div>
    </form>
</div>

<script>
(function () {
    var externalCheckbox = document.getElementById('page_external');
    if (!externalCheckbox) {
        return;
    }
    var internalRows = document.querySelectorAll('.js-page-internal');
    var externalRows = document.querySelectorAll('.js-page-external');
    var urlInput = document.getElementById('page_url');
    var textInput = document.getElementById('page_text');
    var externalUrlInput = document.getElementById('page_url_external');

    function toggleExternal() {
        var isExternal = externalCheckbox.checked;
        internalRows.forEach(function (el) {
            el.style.display = isExternal ? 'none' : '';
        });
        externalRows.forEach(function (el) {
            el.style.display = isExternal ? '' : 'none';
        });
        if (urlInput) {
            urlInput.required = !isExternal;
        }
        if (textInput) {
            textInput.required = !isExternal;
        }
        if (externalUrlInput) {
            externalUrlInput.required = isExternal;
        }
    }

    externalCheckbox.addEventListener('change', toggleExternal);
    toggleExternal();
})();
</script>

{include file='admin/footer.tpl'}
