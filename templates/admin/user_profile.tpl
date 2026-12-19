{include file='admin/header.tpl'}

<div class="adm-card">
    <div class="adm-actions" style="margin-bottom:14px">
        <a href="{router page='admin'}users/" class="adm-btn">← К списку</a>
        <a href="{$oUserProfile->getUserWebPath()|escape:'html'}" class="adm-btn" target="_blank" rel="noopener">Профиль на сайте</a>
        <a href="{$sProfileBaseUrl|escape:'html'}edit/" class="adm-btn">Редактировать</a>
        <form method="post" action="{$sProfileBaseUrl|escape:'html'}" class="adm-inline-form" data-confirm="Принудительно активировать пользователя?">
            <input type="hidden" name="security_ls_key" value="{$LIVESTREET_SECURITY_KEY}">
            <input type="hidden" name="action" value="activate">
            <button type="submit" class="adm-btn{if $oUserProfile->getActivate()} adm-btn-disabled{/if}"{if $oUserProfile->getActivate()} disabled{/if}>Активировать</button>
        </form>
        {if $bUserIsAdmin}
            <form method="post" action="{$sProfileBaseUrl|escape:'html'}" class="adm-inline-form" data-confirm="Снять права администратора?">
                <input type="hidden" name="security_ls_key" value="{$LIVESTREET_SECURITY_KEY}">
                <input type="hidden" name="action" value="admin_remove">
                <button type="submit" class="adm-btn">Снять админа</button>
            </form>
        {else}
            <form method="post" action="{$sProfileBaseUrl|escape:'html'}" class="adm-inline-form" data-confirm="Выдать права администратора?">
                <input type="hidden" name="security_ls_key" value="{$LIVESTREET_SECURITY_KEY}">
                <input type="hidden" name="action" value="admin_add">
                <button type="submit" class="adm-btn">Выдать админа</button>
            </form>
        {/if}
        <form method="post" action="{$sProfileBaseUrl|escape:'html'}" class="adm-inline-form" data-confirm="Удалить пользователя и его данные? Действие необратимо.">
            <input type="hidden" name="security_ls_key" value="{$LIVESTREET_SECURITY_KEY}">
            <input type="hidden" name="action" value="delete">
            <button type="submit" class="adm-btn adm-btn-danger">Удалить пользователя</button>
        </form>
    </div>

    <div class="adm-grid">
        <div>
            <h3>Отправить сообщение</h3>
            <form method="post" action="{$sProfileBaseUrl|escape:'html'}">
                <input type="hidden" name="security_ls_key" value="{$LIVESTREET_SECURITY_KEY}">
                <input type="hidden" name="action" value="send_message">
                <div class="adm-form-row">
                    <label>Тема</label>
                    <input type="text" name="message_title" class="adm-input" maxlength="255">
                </div>
                <div class="adm-form-row">
                    <label>Текст</label>
                    <textarea name="message_text" class="adm-textarea" rows="3" style="min-height:70px"></textarea>
                </div>
                <button type="submit" class="adm-btn">Отправить</button>
            </form>
        </div>

        <div>
            <h3>Пароль:</h3>
            <div class="adm-actions">
                <form method="post" action="{$sProfileBaseUrl|escape:'html'}" class="adm-inline-form" data-confirm="Отправить пользователю письмо со ссылкой для сброса пароля?">
                    <input type="hidden" name="security_ls_key" value="{$LIVESTREET_SECURITY_KEY}">
                    <input type="hidden" name="action" value="reset_password">
                    <button type="submit" class="adm-btn">Сбросить (письмом)</button>
                </form>
                <button type="button" class="adm-btn" onclick="var el=document.getElementById('adm-password-set'); var show=!el || el.style.display === 'none' || !el.style.display; if (el) el.style.display = show ? 'block' : 'none';">Установить</button>
            </div>
            <div id="adm-password-set" style="display:none; margin-top:12px">
                <form method="post" action="{$sProfileBaseUrl|escape:'html'}">
                    <input type="hidden" name="security_ls_key" value="{$LIVESTREET_SECURITY_KEY}">
                    <input type="hidden" name="action" value="set_password">
                    <div class="adm-form-row">
                        <label for="adm_new_password">Новый пароль</label>
                        <input type="text" id="adm_new_password" name="new_password" class="adm-input" value="{$sGeneratedPassword|escape:'html'}" autocomplete="off">
                    </div>
                    <button type="submit" class="adm-btn adm-btn-primary" data-confirm="Установить указанный пароль?">Установить</button>
                </form>
            </div>
        </div>

        <div>
            <h3>{if $aUserBan}Разбанить{else}Забанить{/if}</h3>
            {if $aUserBan}
                <p>
                    Бан: с {$aUserBan.bandate|escape:'html'} до {if $aUserBan.banunlim}бессрочно{else}{$aUserBan.banline|escape:'html'}{/if}
                    {if $aUserBan.bancomment}<br>Причина: {$aUserBan.bancomment|escape:'html'}{/if}
                </p>
                <form method="post" action="{$sProfileBaseUrl|escape:'html'}" class="adm-inline-form" data-confirm="Снять бан?">
                    <input type="hidden" name="security_ls_key" value="{$LIVESTREET_SECURITY_KEY}">
                    <input type="hidden" name="action" value="unban">
                    <button type="submit" class="adm-btn">Разбанить</button>
                </form>
            {else}
                <form method="post" action="{$sProfileBaseUrl|escape:'html'}">
                    <input type="hidden" name="security_ls_key" value="{$LIVESTREET_SECURITY_KEY}">
                    <input type="hidden" name="action" value="ban">
                    <div class="adm-form-row">
                        <label>Срок, дней (0 = бессрочно)</label>
                        <input type="number" name="ban_days" class="adm-input" min="0" value="0" style="max-width:120px">
                    </div>
                    <div class="adm-form-row">
                        <label>Причина</label>
                        <input type="text" name="ban_comment" class="adm-input" maxlength="255">
                    </div>
                    <button type="submit" class="adm-btn adm-btn-danger" data-confirm="Забанить пользователя?">Забанить</button>
                </form>
            {/if}
        </div>
    </div>
</div>

<div class="adm-card">
    <h2>
        {$oUserProfile->getLogin()|escape:'html'}
        {if $aUserBan}<span class="adm-badge adm-badge-danger">забанен</span>{/if}
        {if $bUserIsAdmin}<span class="adm-badge adm-badge-success">админ</span>{/if}
        {if !$oUserProfile->getActivate()}<span class="adm-badge adm-badge-muted">не активирован</span>{/if}
    </h2>

    <div class="adm-tabs">
        <a class="adm-tab{if $sTab == 'info'} is-active{/if}" href="{$sProfileBaseUrl|escape:'html'}">Информация</a>
        <a class="adm-tab{if $sTab == 'blogs'} is-active{/if}" href="{$sProfileBaseUrl|escape:'html'}blogs/">Блоги</a>
        <a class="adm-tab{if $sTab == 'topics'} is-active{/if}" href="{$sProfileBaseUrl|escape:'html'}topics/">Топики</a>
        <a class="adm-tab{if $sTab == 'comments'} is-active{/if}" href="{$sProfileBaseUrl|escape:'html'}comments/">Комментарии</a>
        <a class="adm-tab{if $sTab == 'voted'} is-active{/if}" href="{$sProfileBaseUrl|escape:'html'}voted/">Голосовал за</a>
        <a class="adm-tab{if $sTab == 'votes'} is-active{/if}" href="{$sProfileBaseUrl|escape:'html'}votes/">Голоса за него</a>
        <a class="adm-tab{if $sTab == 'edit'} is-active{/if}" href="{$sProfileBaseUrl|escape:'html'}edit/">Редактировать</a>
    </div>

    {if $sTab == 'info'}
        <table class="adm-table">
            <tbody>
                <tr><th style="width:220px">ID</th><td>{$oUserProfile->getId()}</td></tr>
                <tr><th>Логин</th><td>{$oUserProfile->getLogin()|escape:'html'}</td></tr>
                <tr><th>Email</th><td>{$oUserProfile->getMail()|escape:'html'}</td></tr>
                <tr><th>Дата регистрации</th><td>{$oUserProfile->getDateRegister()|escape:'html'}</td></tr>
                <tr><th>Дата активации</th><td>{$oUserProfile->getDateActivate()|default:'—'|escape:'html'}</td></tr>
                <tr><th>Рейтинг / сила</th><td>{$oUserProfile->getRating()} / {$oUserProfile->getSkill()}</td></tr>
                <tr><th>Топиков / комментариев</th><td>{$iCountTopics} / {$iCountComments}</td></tr>
                <tr><th>Последнее комментирование</th><td>{$oUserProfile->getDateCommentLast()|default:'—'|escape:'html'}</td></tr>
                <tr><th>IP регистрации</th><td>{$oUserProfile->getIpRegister()|escape:'html'}</td></tr>
                <tr><th>Имя</th><td>{$oUserProfile->getProfileName()|default:'—'|escape:'html'}</td></tr>
                <tr><th>Пол</th><td>{$oUserProfile->getProfileSex()|escape:'html'}</td></tr>
                <tr><th>День рождения</th><td>{$oUserProfile->getProfileBirthday()|default:'—'|escape:'html'}</td></tr>
                <tr><th>Страна / регион / город</th><td>{$oUserProfile->getProfileCountry()|default:'—'|escape:'html'} / {$oUserProfile->getProfileRegion()|default:'—'|escape:'html'} / {$oUserProfile->getProfileCity()|default:'—'|escape:'html'}</td></tr>
                <tr><th>О себе</th><td>{$oUserProfile->getProfileAbout()|default:'—'|nl2br}</td></tr>
            </tbody>
        </table>

        <h3 style="margin-top:18px">Контактные поля</h3>
        <table class="adm-table">
            <tbody>
                {foreach from=$aFields item=oField}
                    {if isset($aFieldValues[$oField->getId()]) && $aFieldValues[$oField->getId()] !== ''}
                        <tr>
                            <th style="width:220px">{$oField->getTitle()|escape:'html'} <span class="adm-muted">({$oField->getName()|escape:'html'})</span></th>
                            <td>{$aFieldValues[$oField->getId()]|escape:'html'}</td>
                        </tr>
                    {/if}
                {/foreach}
            </tbody>
        </table>

        <h3 style="margin-top:18px">Статистика голосов</h3>
        <table class="adm-table">
            <tbody>
                <tr><th style="width:220px">Топики</th><td>+{$aVoteStat.cnt_topics_p} / −{$aVoteStat.cnt_topics_m}, сумма: {$aVoteStat.sum_topics_p} / {$aVoteStat.sum_topics_m}</td></tr>
                <tr><th>Комментарии</th><td>+{$aVoteStat.cnt_comments_p} / −{$aVoteStat.cnt_comments_m}, сумма: {$aVoteStat.sum_comments_p} / {$aVoteStat.sum_comments_m}</td></tr>
                <tr><th>Пользователи</th><td>+{$aVoteStat.cnt_users_p} / −{$aVoteStat.cnt_users_m}, сумма: {$aVoteStat.sum_users_p} / {$aVoteStat.sum_users_m}</td></tr>
            </tbody>
        </table>
    {elseif $sTab == 'blogs'}
        <div class="adm-table-wrap">
            <table class="adm-table">
                <thead><tr><th>ID</th><th>Название</th><th>Тип</th><th>Дата</th><th>Рейтинг</th><th>Участники</th></tr></thead>
                <tbody>
                    {if $aBlogs}
                        {foreach from=$aBlogs item=oBlog}
                            <tr>
                                <td>{$oBlog->getId()}</td>
                                <td><a href="{$oBlog->getUrlFull()|escape:'html'}">{$oBlog->getTitle()|escape:'html'}</a></td>
                                <td>{$oBlog->getType()|escape:'html'}</td>
                                <td class="nowrap">{$oBlog->getDateAdd()|escape:'html'}</td>
                                <td>{$oBlog->getRating()}</td>
                                <td>{$oBlog->getCountUser()}</td>
                            </tr>
                        {/foreach}
                    {else}
                        <tr><td colspan="6" class="adm-empty">Блогов нет.</td></tr>
                    {/if}
                </tbody>
            </table>
        </div>
    {elseif $sTab == 'topics'}
        <p class="adm-muted">Всего: {$iItemsCount}</p>
        <div class="adm-table-wrap">
            <table class="adm-table">
                <thead><tr><th>ID</th><th>Заголовок</th><th>Дата</th><th>Рейтинг</th><th>Комментарии</th></tr></thead>
                <tbody>
                    {if $aTopics}
                        {foreach from=$aTopics item=oTopic}
                            <tr>
                                <td>{$oTopic->getId()}</td>
                                <td><a href="{$oTopic->getUrl()|escape:'html'}">{$oTopic->getTitle()|escape:'html'}</a></td>
                                <td class="nowrap">{$oTopic->getDateAdd()|escape:'html'}</td>
                                <td>{$oTopic->getRating()}</td>
                                <td>{$oTopic->getCountComment()}</td>
                            </tr>
                        {/foreach}
                    {else}
                        <tr><td colspan="5" class="adm-empty">Топиков нет.</td></tr>
                    {/if}
                </tbody>
            </table>
        </div>
        {include file='admin/paging.tpl'}
    {elseif $sTab == 'comments'}
        <p class="adm-muted">Всего: {$iItemsCount}</p>
        <div class="adm-table-wrap">
            <table class="adm-table">
                <thead><tr><th>ID</th><th>Текст</th><th>Дата</th><th>Рейтинг</th></tr></thead>
                <tbody>
                    {if $aComments}
                        {foreach from=$aComments item=oComment}
                            <tr>
                                <td>{$oComment->getId()}</td>
                                <td>{$oComment->getText()|strip_tags|truncate:200:'…'|escape:'html'}</td>
                                <td class="nowrap">{$oComment->getDate()|escape:'html'}</td>
                                <td>{$oComment->getRating()}</td>
                            </tr>
                        {/foreach}
                    {else}
                        <tr><td colspan="4" class="adm-empty">Комментариев нет.</td></tr>
                    {/if}
                </tbody>
            </table>
        </div>
        {include file='admin/paging.tpl'}
    {elseif $sTab == 'voted' || $sTab == 'votes'}
        {foreach from=$aVoted key=sKind item=aItems}
            <h3>{if $sKind == 'topics'}Топики{elseif $sKind == 'blogs'}Блоги{elseif $sKind == 'comments'}Комментарии{else}Пользователи{/if}</h3>
            <div class="adm-table-wrap">
                <table class="adm-table">
                    <thead><tr><th>ID</th><th>Объект</th><th>Автор / пользователь</th><th>Голос</th><th>Дата</th></tr></thead>
                    <tbody>
                        {if $aItems}
                            {foreach from=$aItems item=aVote}
                                <tr>
                                    <td>{$aVote.target_id}</td>
                                    <td>{$aVote.title|strip_tags|truncate:120:'…'|escape:'html'}</td>
                                    <td>{$aVote.user_login|escape:'html'}</td>
                                    <td>{$aVote.vote_value}</td>
                                    <td class="nowrap">{$aVote.vote_date|escape:'html'}</td>
                                </tr>
                            {/foreach}
                        {else}
                            <tr><td colspan="5" class="adm-empty">Нет записей.</td></tr>
                        {/if}
                    </tbody>
                </table>
            </div>
        {/foreach}
    {/if}
</div>

{include file='admin/footer.tpl'}
