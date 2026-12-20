/**
 * Редактирование комментариев и история правок (нативный JS, без jQuery).
 */
(function () {
    'use strict';

    var state = {
        commentId: null,
        targetId: 0,
        targetType: 'topic',
        editButton: null,
        buttons: [],
        submitOriginalDisplay: '',
        submitOriginalOnclick: null,
        saved: false
    };

    function ajaxBase() {
        var base = (window.aRouter && window.aRouter.ajax) ? String(window.aRouter.ajax) : '/ajax/';
        if (base.charAt(base.length - 1) !== '/') {
            base += '/';
        }
        return base;
    }

    function request(path, params, callback) {
        var body = [];
        var key;
        params = params || {};
        for (key in params) {
            if (Object.prototype.hasOwnProperty.call(params, key)) {
                body.push(encodeURIComponent(key) + '=' + encodeURIComponent(params[key] === null ? '' : params[key]));
            }
        }
        body.push('security_ls_key=' + encodeURIComponent(window.LIVESTREET_SECURITY_KEY || ''));

        var xhr = new XMLHttpRequest();
        xhr.open('POST', ajaxBase() + path, true);
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded; charset=UTF-8');
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
        xhr.onreadystatechange = function () {
            if (xhr.readyState !== 4) {
                return;
            }
            if (xhr.status >= 200 && xhr.status < 300) {
                var result = null;
                try {
                    result = JSON.parse(xhr.responseText);
                } catch (e) {
                    result = null;
                }
                callback(result);
            } else {
                callback(null);
            }
        };
        xhr.send(body.join('&'));
    }

    function notify(type, title, message) {
        if (window.ls && window.ls.msg) {
            if (type === 'error' && typeof window.ls.msg.error === 'function') {
                window.ls.msg.error(title || 'Ошибка', message || '');
                return;
            }
            if (type === 'notice' && typeof window.ls.msg.notice === 'function') {
                window.ls.msg.notice(title || null, message || '');
                return;
            }
        }
        if (window.console && window.console.log) {
            window.console.log(type + ': ' + (title || '') + ' ' + (message || ''));
        }
    }

    function getReply() {
        return document.getElementById('reply');
    }

    function getTextarea() {
        return document.getElementById('form_comment_text');
    }

    function getReplyInput() {
        return document.getElementById('form_comment_reply');
    }

    function getComment(commentId) {
        return document.getElementById('comment_id_' + commentId);
    }

    function getCommentContent(commentId) {
        return document.getElementById('comment_content_id_' + commentId);
    }

    function getEditorText() {
        if (window.ls && window.ls.comments && window.ls.comments.options && window.ls.comments.options.wysiwyg
            && window.tinyMCE && window.tinyMCE.activeEditor
        ) {
            return window.tinyMCE.activeEditor.getContent();
        }
        var textarea = getTextarea();
        return textarea ? textarea.value : '';
    }

    function setEditorText(text) {
        var textarea = getTextarea();
        if (!textarea) {
            return;
        }
        if (window.ls && window.ls.comments && window.ls.comments.options && window.ls.comments.options.wysiwyg
            && window.tinyMCE
        ) {
            window.tinyMCE.execCommand('mceRemoveControl', false, 'form_comment_text');
            textarea.value = text;
            window.tinyMCE.execCommand('mceAddControl', true, 'form_comment_text');
        } else {
            textarea.value = text;
        }
        if (typeof window.Event === 'function') {
            try {
                textarea.dispatchEvent(new window.Event('input', {bubbles: true}));
            } catch (e) {
                // старые браузеры
            }
        }
    }

    function modalConfig() {
        var modal = document.getElementById('comment-edit-history-modal');
        var data = {
            showHistory: false,
            showCancel: true,
            labels: {
                save: 'Сохранить',
                cancel: 'Отменить',
                history: 'История'
            },
            modal: modal,
            overlay: document.getElementById('comment-edit-history-overlay')
        };
        if (!modal) {
            return data;
        }
        data.showHistory = String(modal.getAttribute('data-show-history') || '') !== '';
        data.showCancel = String(modal.getAttribute('data-show-cancel') || '') !== '';
        var save = modal.getAttribute('data-label-save');
        var cancel = modal.getAttribute('data-label-cancel');
        var history = modal.getAttribute('data-label-history');
        if (save) {
            data.labels.save = save;
        }
        if (cancel) {
            data.labels.cancel = cancel;
        }
        if (history) {
            data.labels.history = history;
        }
        return data;
    }

    function createButton(label, id, primary) {
        var button = document.createElement('button');
        button.type = 'button';
        button.id = id;
        button.className = 'button' + (primary ? ' button-primary' : '');
        button.textContent = label;
        return button;
    }

    function removeEditButtons() {
        var i;
        for (i = 0; i < state.buttons.length; i++) {
            if (state.buttons[i] && state.buttons[i].parentNode) {
                state.buttons[i].parentNode.removeChild(state.buttons[i]);
            }
        }
        state.buttons = [];
        state.editButton = null;
    }

    function restoreSubmitButton() {
        var submit = document.getElementById('comment-button-submit');
        if (!submit) {
            return;
        }
        submit.style.display = state.submitOriginalDisplay;
        submit.onclick = null;
        if (state.submitOriginalOnclick === null) {
            submit.removeAttribute('onclick');
        } else {
            submit.setAttribute('onclick', state.submitOriginalOnclick);
        }
    }

    function closeEditForm(clearText) {
        if (state.commentId === null) {
            return;
        }
        removeEditButtons();
        restoreSubmitButton();

        var reply = getReply();
        if (reply) {
            reply.style.display = 'none';
        }
        var replyInput = getReplyInput();
        if (replyInput) {
            replyInput.value = '0';
        }
        if (clearText) {
            setEditorText('');
        }
        if (window.ls && window.ls.comments) {
            window.ls.comments.iCurrentShowFormComment = 0;
        }

        state.commentId = null;
        state.targetId = 0;
        state.targetType = 'topic';
        state.submitOriginalDisplay = '';
        state.submitOriginalOnclick = null;
        state.saved = false;
    }

    function showReplyForm(commentId) {
        var reply = getReply();
        if (!reply) {
            return false;
        }
        var comment = getComment(commentId);
        if (comment && comment.parentNode && reply.parentNode !== comment.parentNode) {
            // Перемещаем форму непосредственно после комментария
        }
        if (window.ls && window.ls.comments && typeof window.ls.comments.toggleCommentForm === 'function') {
            window.ls.comments.toggleCommentForm(commentId, true);
        } else if (comment && comment.parentNode) {
            comment.parentNode.insertBefore(reply, comment.nextSibling);
            reply.style.display = 'block';
        }
        reply.style.display = 'block';
        var replyInput = getReplyInput();
        if (replyInput) {
            replyInput.value = String(commentId);
        }
        return true;
    }

    function installEditUI(commentId, options) {
        var reply = getReply();
        var submit = document.getElementById('comment-button-submit');
        if (!reply || !submit || !submit.parentNode) {
            return;
        }

        state.commentId = commentId;
        state.targetId = options.targetId || 0;
        state.targetType = options.targetType || 'topic';
        state.submitOriginalDisplay = submit.style.display;
        state.submitOriginalOnclick = submit.hasAttribute('onclick') ? submit.getAttribute('onclick') : null;
        state.saved = false;

        submit.style.display = 'none';
        submit.removeAttribute('onclick');
        submit.onclick = function (e) {
            if (state.editButton) {
                state.editButton.click();
            }
            if (e && e.preventDefault) {
                e.preventDefault();
            }
            return false;
        };

        var cfg = modalConfig();
        var editButton = createButton(cfg.labels.save, 'comment-button-submit-edit', true);
        editButton.addEventListener('click', function (e) {
            e.preventDefault();
            saveEdit();
        });
        submit.parentNode.insertBefore(editButton, submit.nextSibling);
        state.editButton = editButton;
        state.buttons.push(editButton);

        var addAfter = editButton;
        if (cfg.showCancel) {
            var cancelButton = createButton(cfg.labels.cancel, 'comment-button-cancel-edit', false);
            cancelButton.addEventListener('click', function (e) {
                e.preventDefault();
                closeEditForm(true);
            });
            addAfter.parentNode.insertBefore(cancelButton, addAfter.nextSibling);
            state.buttons.push(cancelButton);
            addAfter = cancelButton;
        }
        if (cfg.showHistory && options.hasHistory && cfg.modal) {
            var historyButton = createButton(cfg.labels.history, 'comment-button-history-edit', false);
            historyButton.addEventListener('click', function (e) {
                e.preventDefault();
                showHistory();
            });
            addAfter.parentNode.insertBefore(historyButton, addAfter.nextSibling);
            state.buttons.push(historyButton);
        }
    }

    function openEditForm(link) {
        var commentId = parseInt(link.getAttribute('data-comment-id') || '0', 10);
        if (!commentId) {
            return;
        }
        if (state.commentId === commentId) {
            closeEditForm(true);
            return;
        }
        if (state.commentId !== null) {
            closeEditForm(true);
        }

        var commentContent = getCommentContent(commentId);
        if (commentContent) {
            commentContent.classList.add('loader');
        }
        request('comment/source/', {idComment: commentId}, function (result) {
            if (commentContent) {
                commentContent.classList.remove('loader');
            }
            if (!result) {
                notify('error', 'Ошибка', 'Попробуйте позже');
                return;
            }
            if (result.bStateError) {
                notify('error', result.sMsgTitle || 'Ошибка', result.sMsg || '');
                return;
            }
            if (!showReplyForm(commentId)) {
                return;
            }
            installEditUI(commentId, {
                targetId: parseInt(link.getAttribute('data-target-id') || '0', 10),
                targetType: link.getAttribute('data-target-type') || 'topic',
                hasHistory: !!result.bHasHistory
            });
            setEditorText(result.sCommentSource || '');
            if (window.ls && window.ls.comments && typeof window.ls.comments.enableFormComment === 'function') {
                window.ls.comments.enableFormComment();
            }
            var textarea = getTextarea();
            if (textarea && typeof textarea.focus === 'function') {
                textarea.focus();
            }
        });
    }

    function updateCommentContent(commentId, html) {
        var content = getCommentContent(commentId);
        if (!content) {
            return;
        }
        var textBox = content.querySelector('.text');
        if (textBox && !textBox.classList.contains('comment-content')) {
            textBox.innerHTML = html;
        } else {
            content.innerHTML = html;
        }
    }

    function removeEditLink(commentId) {
        var comment = getComment(commentId);
        if (!comment) {
            return;
        }
        var links = comment.querySelectorAll('.comment-edit-link');
        var i;
        for (i = 0; i < links.length; i++) {
            var parent = links[i].parentNode;
            if (parent && parent.tagName === 'LI') {
                parent.parentNode.removeChild(parent);
            } else if (parent) {
                parent.removeChild(links[i]);
            }
        }
    }

    function saveEdit() {
        if (state.commentId === null || !state.editButton) {
            return;
        }
        var commentId = state.commentId;
        var text = getEditorText();
        state.editButton.disabled = true;

        request('comment/edit/', {idComment: commentId, comment_text: text}, function (result) {
            if (state.editButton) {
                state.editButton.disabled = false;
            }
            if (!result) {
                notify('error', 'Ошибка', 'Попробуйте позже');
                return;
            }
            if (result.bStateError) {
                notify('error', result.sMsgTitle || 'Ошибка', result.sMsg || '');
                return;
            }
            if (result.sMsg) {
                notify('notice', result.sMsgTitle || null, result.sMsg);
            }
            if (result.bEdited) {
                updateCommentContent(commentId, result.sCommentText || '');
                state.saved = true;
            }
            if (!result.bCanEditMore) {
                removeEditLink(commentId);
            }
            closeEditForm(true);
        });
    }

    function showHistory() {
        if (state.commentId === null) {
            return;
        }
        var cfg = modalConfig();
        if (!cfg.modal || !cfg.overlay) {
            return;
        }
        var historyButton = document.getElementById('comment-button-history-edit');
        if (historyButton) {
            historyButton.disabled = true;
        }
        request('comment/history/', {idComment: state.commentId}, function (result) {
            if (historyButton) {
                historyButton.disabled = false;
            }
            if (!result) {
                notify('error', 'Ошибка', 'Попробуйте позже');
                return;
            }
            if (result.bStateError) {
                notify('error', result.sMsgTitle || 'Ошибка', result.sMsg || '');
                return;
            }
            var content = document.getElementById('comment-edit-history-content');
            if (content) {
                content.innerHTML = result.sContent || '';
            }
            cfg.modal.removeAttribute('hidden');
            cfg.overlay.removeAttribute('hidden');
        });
    }

    function closeHistory() {
        var modal = document.getElementById('comment-edit-history-modal');
        var overlay = document.getElementById('comment-edit-history-overlay');
        if (modal) {
            modal.setAttribute('hidden', 'hidden');
        }
        if (overlay) {
            overlay.setAttribute('hidden', 'hidden');
        }
    }

    function onDocumentClick(e) {
        var target = e.target || e.srcElement;
        if (!target || !target.closest) {
            return;
        }
        var link = target.closest('.comment-edit-link');
        if (link) {
            e.preventDefault();
            openEditForm(link);
            return;
        }
        if (target.closest('[data-comment-edit-close]')) {
            e.preventDefault();
            closeHistory();
            return;
        }
        if (target.id === 'comment-edit-history-overlay') {
            closeHistory();
        }
    }

    function init() {
        document.addEventListener('click', onDocumentClick, false);
        document.addEventListener('keydown', function (e) {
            if ((e.key === 'Escape' || e.keyCode === 27)) {
                closeHistory();
            }
        }, false);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init, false);
    } else {
        init();
    }
})();
