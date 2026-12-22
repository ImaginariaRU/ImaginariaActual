{include file='admin/header.tpl'}

<div class="adm-card">
    <div class="adm-toolbar">
        <a href="{router page='admin'}pages/new/" class="adm-btn adm-btn-primary">+ Добавить страницу</a>
    </div>
    <div class="adm-table-wrap">
        <table class="adm-table">
            <thead>
                <tr>
                    <th>Название</th>
                    <th>URL</th>
                    <th>Активна</th>
                    <th>На главной</th>
                    <th>Сортировка</th>
                    <th>Действия</th>
                </tr>
            </thead>
            <tbody>
                {if $aPages}
                    {foreach from=$aPages item=oPage}
                        <tr>
                            <td>
                                <span style="padding-left: {$oPage->getLevel()*20}px">
                                    {if $oPage->getLevel()>0}↳ {/if}
                                    <a href="{if $oPage->getUrlExternal()}{$oPage->getUrlExternal()|escape:'html'}{else}{router page='page'}{$oPage->getUrlFull()}/{/if}"{if $oPage->getUrlExternal()} target="_blank" rel="noopener noreferrer"{/if}>{$oPage->getTitle()|escape:'html'}</a>
                                </span>
                            </td>
                            <td>
                                {if $oPage->getUrlExternal()}
                                    <a href="{$oPage->getUrlExternal()|escape:'html'}" target="_blank" rel="noopener noreferrer"><code>{$oPage->getUrlExternal()|escape:'html'}</code></a>
                                {else}
                                    <code>/{$oPage->getUrlFull()|escape:'html'}/</code>
                                {/if}
                            </td>
                            <td>{if $oPage->getActive()}<span class="adm-badge adm-badge-success">да</span>{else}<span class="adm-badge adm-badge-muted">нет</span>{/if}</td>
                            <td>{if $oPage->getMain()}<span class="adm-badge adm-badge-success">да</span>{else}<span class="adm-badge adm-badge-muted">нет</span>{/if}</td>
                            <td>{$oPage->getSort()}</td>
                            <td class="nowrap">
                                <a href="{router page='admin'}pages/edit/{$oPage->getId()}/" class="adm-btn adm-btn-sm adm-btn-success">Редактировать</a>
                                <form method="post" action="{router page='admin'}pages/" class="adm-inline-form">
                                    <input type="hidden" name="security_ls_key" value="{$LIVESTREET_SECURITY_KEY}">
                                    <input type="hidden" name="action" value="sort">
                                    <input type="hidden" name="page_id" value="{$oPage->getId()}">
                                    <input type="hidden" name="direction" value="up">
                                    <button type="submit" class="adm-btn adm-btn-sm" title="Переместить выше">↑</button>
                                </form>
                                <form method="post" action="{router page='admin'}pages/" class="adm-inline-form">
                                    <input type="hidden" name="security_ls_key" value="{$LIVESTREET_SECURITY_KEY}">
                                    <input type="hidden" name="action" value="sort">
                                    <input type="hidden" name="page_id" value="{$oPage->getId()}">
                                    <input type="hidden" name="direction" value="down">
                                    <button type="submit" class="adm-btn adm-btn-sm" title="Переместить ниже">↓</button>
                                </form>
                                <form method="post" action="{router page='admin'}pages/" class="adm-inline-form" data-confirm="Удалить страницу «{$oPage->getTitle()|escape:'html'}» со всеми вложенными?">
                                    <input type="hidden" name="security_ls_key" value="{$LIVESTREET_SECURITY_KEY}">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="page_id" value="{$oPage->getId()}">
                                    <button type="submit" class="adm-btn adm-btn-sm adm-btn-danger">Удалить</button>
                                </form>
                            </td>
                        </tr>
                    {/foreach}
                {else}
                    <tr><td colspan="6" class="adm-empty">Страниц нет.</td></tr>
                {/if}
            </tbody>
        </table>
    </div>
</div>

{include file='admin/footer.tpl'}
