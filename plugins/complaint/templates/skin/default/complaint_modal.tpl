<div class="complaint-overlay" id="complaint_overlay" hidden></div>
<div class="modal modal-complaint-window" id="window_complaint" role="dialog" aria-modal="true" aria-labelledby="complaint_dialog_title" aria-hidden="true">
    <header class="modal-header">
        <h3 id="complaint_dialog_title">{$aLang.plugin.complaint.dialog_title|default:'Пожаловаться'}</h3>
        <button type="button" class="close complaint-close" aria-label="Закрыть"></button>
    </header>
    <form method="POST" action="" id="form_complaint" class="modal-content">
        <input type="hidden" id="form_complaint_topic_id" name="topic_id" value="0">
        <input type="hidden" name="security_ls_key" value="{$LIVESTREET_SECURITY_KEY}">
        <p class="complaint-field">
            <label for="complaint_text">{$aLang.plugin.complaint.complaint_text|default:'Текст'}</label>
            <textarea name="complaint_text" id="complaint_text" class="input-text input-width-full complaint-textarea" rows="5" maxlength="{$oConfig->GetValue('plugin.complaint.text.max_length')}"></textarea>
        </p>
        <div class="complaint-actions">
            <button type="button" class="button complaint-cancel">{$aLang.plugin.complaint.button.cancel|default:'Отмена'}</button>
            <button type="submit" class="button button-primary complaint-submit">{$aLang.plugin.complaint.button.submit|default:'Отправить'}</button>
        </div>
    </form>
</div>
