<div class="comment-edit-history-overlay" id="comment-edit-history-overlay" hidden></div>
<div class="comment-edit-history-modal" id="comment-edit-history-modal" role="dialog" aria-modal="true" aria-labelledby="comment-edit-history-title" hidden
     data-show-history="{if $bCommentEditShowHistory}1{/if}"
     data-show-cancel="{if $bCommentEditShowCancel}1{/if}"
     data-label-save="{$aLang.comment_edit_button_title|escape:'html'}"
     data-label-cancel="{$aLang.comment_edit_cancel_button_title|escape:'html'}"
     data-label-history="{$aLang.comment_edit_history_button_title|escape:'html'}">
    <header class="comment-edit-history-header">
        <h3 id="comment-edit-history-title">{$aLang.comment_edit_history_window_title|escape:'html'}</h3>
        <button type="button" class="comment-edit-history-close" data-comment-edit-close aria-label="{$aLang.comment_edit_cancel_button_title|escape:'html'}">&times;</button>
    </header>
    <div class="comment-edit-history-content" id="comment-edit-history-content"></div>
</div>
