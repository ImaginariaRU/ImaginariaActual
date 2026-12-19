{include file='admin/header.tpl'}

<div class="adm-grid">
    <div class="adm-card">
        <div class="adm-stat-label">Пользователи</div>
        <div class="adm-stat-value">{$aDashboard.counts.users|number_format:0:',':' '}</div>
        <div class="adm-muted">активных: {$aDashboard.counts.users_active|number_format:0:',':' '}, админов: {$aDashboard.counts.admins}</div>
    </div>
    <div class="adm-card">
        <div class="adm-stat-label">Блоги</div>
        <div class="adm-stat-value">{$aDashboard.counts.blogs|number_format:0:',':' '}</div>
    </div>
    <div class="adm-card">
        <div class="adm-stat-label">Публикации</div>
        <div class="adm-stat-value">{$aDashboard.counts.topics|number_format:0:',':' '}</div>
    </div>
    <div class="adm-card">
        <div class="adm-stat-label">Комментарии</div>
        <div class="adm-stat-value">{$aDashboard.counts.comments|number_format:0:',':' '}</div>
    </div>
    <div class="adm-card">
        <div class="adm-stat-label">Активные баны</div>
        <div class="adm-stat-value">{$aDashboard.counts.bans}</div>
    </div>
    <div class="adm-card">
        <div class="adm-stat-label">Домены email</div>
        <div class="adm-stat-value">{$aDashboard.counts.email_domains}</div>
    </div>
</div>

<div class="adm-card">
    <h2>Версии и окружение</h2>
    <table class="adm-table">
        <tbody>
            <tr><th style="width:220px">PHP</th><td>{$aDashboard.versions.php}</td></tr>
            <tr><th>Smarty</th><td>{$aDashboard.versions.smarty}</td></tr>
            <tr><th>LiveStreet</th><td>{$aDashboard.versions.ls}</td></tr>
            <tr><th>База данных</th><td>{$aDashboard.database.version}</td></tr>
        </tbody>
    </table>
</div>

<div class="adm-card">
    <h2>Сайт</h2>
    <table class="adm-table">
        <tbody>
            <tr><th style="width:220px">Название</th><td>{$aDashboard.site.name|escape:'html'}</td></tr>
            <tr><th>URL</th><td>{$aDashboard.site.url|escape:'html'}</td></tr>
            <tr><th>Скин</th><td>{$aDashboard.site.skin|escape:'html'}</td></tr>
            <tr>
                <th>Активные плагины ({$aDashboard.site.plugins_count})</th>
                <td>{foreach from=$aDashboard.site.plugins item=sPlugin}<span class="adm-badge">{$sPlugin|escape:'html'}</span> {/foreach}</td>
            </tr>
            <tr><th>Клиент</th><td class="adm-muted">{$aDashboard.site.client|escape:'html'}</td></tr>
        </tbody>
    </table>
</div>

<div class="adm-card">
    <h2>Нагрузка и производительность</h2>
    <table class="adm-table">
        <tbody>
            <tr>
                <th style="width:220px">Load average</th>
                <td>
                    {if $aDashboard.runtime.load_avg}
                        {foreach from=$aDashboard.runtime.load_avg item=fLoad name=load}{$fLoad|string_format:'%.2f'}{if !$smarty.foreach.load.last}, {/if}{/foreach}
                    {else}
                        <span class="adm-muted">недоступно</span>
                    {/if}
                </td>
            </tr>
            <tr><th>Память</th><td>{$aDashboard.runtime.memory_current_h} (пик: {$aDashboard.runtime.memory_peak_h})</td></tr>
            <tr><th>Время инициализации</th><td>{$aDashboard.runtime.time_init|string_format:'%.3f'} с</td></tr>
            <tr><th>SQL</th><td>запросов: {$aDashboard.runtime.sql_count}, время: {$aDashboard.runtime.sql_time|string_format:'%.3f'} с</td></tr>
            <tr>
                <th>Кэш</th>
                <td>
                    backend: {$aDashboard.runtime.cache_type}, get: {$aDashboard.runtime.cache_stats.count_get|default:0},
                    set: {$aDashboard.runtime.cache_stats.count_set|default:0},
                    время: {$aDashboard.runtime.cache_stats.time|default:0|string_format:'%.3f'} с;
                    Redis: {if $aDashboard.runtime.redis_enabled}включён (DB #{$aDashboard.runtime.redis_database}){else}отключён{/if}
                </td>
            </tr>
        </tbody>
    </table>
</div>

{include file='admin/footer.tpl'}
