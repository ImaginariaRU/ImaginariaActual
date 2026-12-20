<div class="modal modal-complaint-window" id="window_complaint">
    <header class="modal-header">
        <h3>{$aLang.plugin.complaint.dialog_title|default:'Пожаловаться'}</h3>
        <a href="#" class="close jqmClose" aria-label="Закрыть"></a>
    </header>
    <form method="POST" action="" enctype="multipart/form-data" id="form_complaint" onsubmit="return false;" class="modal-content">
        <input type="hidden" id="form_complaint_topic_id" name="topic_id" value="0">
        <p class="complaint-field">
            <label for="complaint_text">{$aLang.plugin.complaint.complaint_text|default:'Текст'}</label>
            <textarea name="complaint_text" id="complaint_text" class="input-text input-width-full complaint-textarea" rows="5" maxlength="{$oConfig->GetValue('plugin.complaint.text.max_length')}"></textarea>
        </p>
        <div class="complaint-actions">
            <button type="submit" class="button jqmClose">{$aLang.plugin.complaint.button.cancel|default:'Отмена'}</button>
            <button type="button" class="button button-primary" onclick="ls.complaint.sendComplaint();">{$aLang.plugin.complaint.button.submit|default:'Отправить'}</button>
        </div>
    </form>
</div>
