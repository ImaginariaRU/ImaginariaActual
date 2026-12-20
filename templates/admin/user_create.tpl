{include file='admin/header.tpl'}

<div class="adm-card">
    <div class="adm-actions" style="margin-bottom:14px">
        <a href="{router page='admin'}users/" class="adm-btn">← К списку</a>
    </div>
    <h2>Новый пользователь</h2>

    <form method="post" action="{router page='admin'}users/add/">
        <input type="hidden" name="security_ls_key" value="{$LIVESTREET_SECURITY_KEY}">
        <input type="hidden" name="action" value="create_user">

        <div class="adm-form-row">
            <label for="adm_login">Логин</label>
            <input type="text" id="adm_login" name="login" class="adm-input" value="{$aCreate.login|escape:'html'}" maxlength="30" required>
        </div>
        <div class="adm-form-row">
            <label for="adm_mail">Email</label>
            <input type="email" id="adm_mail" name="mail" class="adm-input" value="{$aCreate.mail|escape:'html'}" required>
            <div class="adm-muted">Проверка домена по спискам при создании из админки не применяется.</div>
        </div>
        <div class="adm-form-row">
            <label for="adm_profile_name">Имя</label>
            <input type="text" id="adm_profile_name" name="profile_name" class="adm-input" maxlength="50" value="{$aCreate.profile_name|escape:'html'}">
        </div>
        <div class="adm-form-row">
            <label for="adm_password">Пароль</label>
            <input type="text" id="adm_password" name="password" class="adm-input" value="{$aCreate.password|escape:'html'}" autocomplete="off" required>
        </div>

        <details class="adm-user-extra">
            <summary>Дополнительно</summary>
            <div class="adm-form-row">
                <label for="adm_profile_sex">Пол</label>
                <select id="adm_profile_sex" name="profile_sex" class="adm-select">
                    <option value="other"{if $aCreate.profile_sex == 'other'} selected{/if}>не указан</option>
                    <option value="man"{if $aCreate.profile_sex == 'man'} selected{/if}>мужской</option>
                    <option value="woman"{if $aCreate.profile_sex == 'woman'} selected{/if}>женский</option>
                </select>
            </div>
            <div class="adm-form-row">
                <label for="adm_profile_birthday">День рождения</label>
                <input type="date" id="adm_profile_birthday" name="profile_birthday" class="adm-input" value="{$aCreate.profile_birthday|escape:'html'}" style="max-width:200px">
            </div>
            <div class="adm-form-row">
                <label for="adm_profile_country">Страна</label>
                <input type="text" id="adm_profile_country" name="profile_country" class="adm-input" maxlength="30" value="{$aCreate.profile_country|escape:'html'}">
            </div>
            <div class="adm-form-row">
                <label for="adm_profile_region">Регион</label>
                <input type="text" id="adm_profile_region" name="profile_region" class="adm-input" maxlength="30" value="{$aCreate.profile_region|escape:'html'}">
            </div>
            <div class="adm-form-row">
                <label for="adm_profile_city">Город</label>
                <input type="text" id="adm_profile_city" name="profile_city" class="adm-input" maxlength="30" value="{$aCreate.profile_city|escape:'html'}">
            </div>
            <div class="adm-form-row">
                <label for="adm_profile_about">О себе</label>
                <textarea id="adm_profile_about" name="profile_about" class="adm-textarea">{$aCreate.profile_about|escape:'html'}</textarea>
            </div>
        </details>

        <div class="adm-form-row">
            <label><input type="checkbox" name="activate" value="1"{if $aCreate.activate} checked{/if}> активировать</label>
        </div>
        <div class="adm-form-row">
            <label><input type="checkbox" name="with_blog" value="1"{if $aCreate.with_blog} checked{/if}> с блогом</label>
        </div>
        <div class="adm-form-row">
            <label><input type="checkbox" name="send_email" value="1"{if $aCreate.send_email} checked{/if}> выслать письмо о регистрации</label>
        </div>

        <div class="adm-actions" style="justify-content:space-between; margin-top:18px">
            <a href="{router page='admin'}users/" class="adm-btn">← Назад</a>
            <button type="submit" class="adm-btn adm-btn-primary">Создать</button>
        </div>
    </form>
</div>

{include file='admin/footer.tpl'}
