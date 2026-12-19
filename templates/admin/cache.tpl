{include file='admin/header.tpl'}

<div class="adm-card">
    <h2>Сброс кэшей</h2>
    <p class="adm-muted">Действия независимы и выполняются только по нажатию кнопки подтверждения.</p>
    <table class="adm-table">
        <thead>
            <tr>
                <th>Кэш</th>
                <th>Расположение</th>
                <th class="nowrap">Действие</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>
                    <strong>Redis / кэш приложения</strong><br>
                    <span class="adm-muted">
                        backend: {$aCachePaths.cache_type};
                        Redis: {if $aCachePaths.redis_enabled}включён, DB #{$aCachePaths.redis_database}{else}отключён{/if}
                    </span>
                </td>
                <td class="adm-muted">Redis DB #{$aCachePaths.redis_database} + кэш приложения</td>
                <td class="nowrap">
                    <form method="post" action="{router page='admin'}cache/" class="adm-inline-form" data-confirm="Очистить Redis и кэш приложения?">
                        <input type="hidden" name="security_ls_key" value="{$LIVESTREET_SECURITY_KEY}">
                        <input type="hidden" name="action" value="redis">
                        <button type="submit" class="adm-btn adm-btn-danger">Очистить</button>
                    </form>
                </td>
            </tr>
            <tr>
                <td><strong>Smarty compiled</strong></td>
                <td class="adm-muted">{$aCachePaths.smarty_compiled|escape:'html'}</td>
                <td class="nowrap">
                    <form method="post" action="{router page='admin'}cache/" class="adm-inline-form" data-confirm="Очистить Smarty compiled?">
                        <input type="hidden" name="security_ls_key" value="{$LIVESTREET_SECURITY_KEY}">
                        <input type="hidden" name="action" value="smarty">
                        <button type="submit" class="adm-btn">Очистить</button>
                    </form>
                </td>
            </tr>
            <tr>
                <td><strong>Кэш минификации CSS/JS</strong></td>
                <td class="adm-muted">{$aCachePaths.assets_cache|escape:'html'}</td>
                <td class="nowrap">
                    <form method="post" action="{router page='admin'}cache/" class="adm-inline-form" data-confirm="Очистить кэш минификации CSS/JS?">
                        <input type="hidden" name="security_ls_key" value="{$LIVESTREET_SECURITY_KEY}">
                        <input type="hidden" name="action" value="assets">
                        <button type="submit" class="adm-btn">Очистить</button>
                    </form>
                </td>
            </tr>
        </tbody>
    </table>
</div>

{include file='admin/footer.tpl'}
