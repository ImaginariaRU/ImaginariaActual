{include file='admin/header.tpl'}

<div class="adm-card">
    <div class="adm-actions" style="margin-bottom:14px">
        <a href="{$sProfileBaseUrl|escape:'html'}" class="adm-btn">← К профилю</a>
    </div>
    <h2>Редактирование: {$oUserProfile->getLogin()|escape:'html'}</h2>
    <div class="adm-actions" style="margin-bottom:14px">
        <span id="user-edit-state" class="adm-badge adm-badge-muted">Изменений нет</span>
        <span class="adm-muted">Изменённые поля подсвечиваются.</span>
    </div>

    <form method="post" action="{$sProfileBaseUrl|escape:'html'}edit/" id="user-edit-form">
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
            <button type="submit" class="adm-btn adm-btn-primary" id="user-edit-save">Сохранить</button>
            <a href="{$sProfileBaseUrl|escape:'html'}" class="adm-btn">Отмена</a>
        </div>
    </form>
</div>

<script>
(function () {
    'use strict';

    var form = document.getElementById('user-edit-form');
    var status = document.getElementById('user-edit-state');
    var saveButton = document.getElementById('user-edit-save');
    if (!form || !status || !saveButton) {
        return;
    }

    var controls = Array.prototype.slice.call(
        form.querySelectorAll('input:not([type="hidden"]):not([type="submit"]):not([type="button"]), select, textarea')
    );

    controls.forEach(function (control) {
        if (control.type === 'checkbox' || control.type === 'radio') {
            control.dataset.initial = control.checked ? '1' : '0';
        } else {
            control.dataset.initial = control.value;
        }
    });

    function currentValue(control) {
        if (control.type === 'checkbox' || control.type === 'radio') {
            return control.checked ? '1' : '0';
        }
        return control.value;
    }

    function updateState() {
        var changedCount = 0;
        controls.forEach(function (control) {
            var isChanged = currentValue(control) !== control.dataset.initial;
            var row = control.closest ? control.closest('.adm-form-row') : null;
            if (row) {
                row.classList.toggle('is-changed', isChanged);
            }
            if (isChanged) {
                changedCount++;
            }
        });

        if (changedCount > 0) {
            status.textContent = 'Изменено полей: ' + changedCount + ' — требуется сохранение';
            status.className = 'adm-badge adm-badge-warning';
            saveButton.disabled = false;
        } else {
            status.textContent = 'Изменений нет';
            status.className = 'adm-badge adm-badge-muted';
            saveButton.disabled = true;
        }
    }

    form.addEventListener('input', updateState);
    form.addEventListener('change', updateState);
    updateState();

    window.addEventListener('beforeunload', function (event) {
        if (!saveButton.disabled) {
            event.preventDefault();
            event.returnValue = '';
        }
    });
})();
</script>
{include file='admin/footer.tpl'}
