{include file='admin/header.tpl'}

<div class="adm-card">
    <div class="adm-actions" style="margin-bottom:14px">
        <a href="{$sProfileBaseUrl|escape:'html'}" class="adm-btn">← К профилю</a>
    </div>
    <h2>Редактирование: {$oUserProfile->getLogin()|escape:'html'}</h2>

    <form method="post" action="{$sProfileBaseUrl|escape:'html'}edit/">
        <input type="hidden" name="security_ls_key" value="{$LIVESTREET_SECURITY_KEY}">
        <input type="hidden" name="action" value="save_profile">

        <div class="adm-form-row">
            <label for="adm_login">Логин</label>
            <input type="text" id="adm_login" name="login" class="adm-input" value="{$oUserProfile->getLogin()|escape:'html'}" required>
        </div>
        <div class="adm-form-row">
            <label for="adm_mail">Email</label>
            <input type="email" id="adm_mail" name="mail" class="adm-input" value="{$oUserProfile->getMail()|escape:'html'}" required>
            <div class="adm-muted">Проверка домена по спискам при смене email не применяется.</div>
        </div>
        <div class="adm-form-row">
            <label for="adm_profile_name">Имя</label>
            <input type="text" id="adm_profile_name" name="profile_name" class="adm-input" maxlength="50" value="{$oUserProfile->getProfileName()|escape:'html'}">
        </div>
        <div class="adm-form-row">
            <label for="adm_profile_sex">Пол</label>
            <select id="adm_profile_sex" name="profile_sex" class="adm-select">
                <option value="other"{if $oUserProfile->getProfileSex() == 'other'} selected{/if}>не указан</option>
                <option value="man"{if $oUserProfile->getProfileSex() == 'man'} selected{/if}>мужской</option>
                <option value="woman"{if $oUserProfile->getProfileSex() == 'woman'} selected{/if}>женский</option>
            </select>
        </div>
        <div class="adm-form-row">
            <label for="adm_profile_birthday">День рождения</label>
            <input type="date" id="adm_profile_birthday" name="profile_birthday" class="adm-input" value="{$sBirthdayValue|escape:'html'}" style="max-width:200px">
        </div>
        <div class="adm-form-row">
            <label for="adm_profile_country">Страна</label>
            <input type="text" id="adm_profile_country" name="profile_country" class="adm-input" maxlength="30" value="{$oUserProfile->getProfileCountry()|escape:'html'}">
        </div>
        <div class="adm-form-row">
            <label for="adm_profile_region">Регион</label>
            <input type="text" id="adm_profile_region" name="profile_region" class="adm-input" maxlength="30" value="{$oUserProfile->getProfileRegion()|escape:'html'}">
        </div>
        <div class="adm-form-row">
            <label for="adm_profile_city">Город</label>
            <input type="text" id="adm_profile_city" name="profile_city" class="adm-input" maxlength="30" value="{$oUserProfile->getProfileCity()|escape:'html'}">
        </div>
        <div class="adm-form-row">
            <label for="adm_profile_about">О себе</label>
            <textarea id="adm_profile_about" name="profile_about" class="adm-textarea">{$oUserProfile->getProfileAbout()|escape:'html'}</textarea>
        </div>

        <h3>Контактные поля</h3>
        {foreach from=$aFields item=oField}
            <div class="adm-form-row">
                <label for="adm_user_field_{$oField->getId()}">{$oField->getTitle()|escape:'html'} <span class="adm-muted">({$oField->getName()|escape:'html'}, {$oField->getType()|escape:'html'})</span></label>
                <input type="text" id="adm_user_field_{$oField->getId()}" name="user_field_{$oField->getId()}" class="adm-input" value="{if isset($aFieldValues[$oField->getId()])}{$aFieldValues[$oField->getId()]|escape:'html'}{/if}">
            </div>
        {/foreach}

        <div class="adm-actions" style="margin-top:18px">
            <button type="submit" class="adm-btn adm-btn-primary">Сохранить</button>
            <a href="{$sProfileBaseUrl|escape:'html'}" class="adm-btn">Отмена</a>
        </div>
    </form>
</div>

{include file='admin/footer.tpl'}
