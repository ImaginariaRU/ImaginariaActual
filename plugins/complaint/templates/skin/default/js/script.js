(function () {
    'use strict';

    function initComplaint() {
        var modal = document.getElementById('window_complaint');
        var overlay = document.getElementById('complaint_overlay');
        var form = document.getElementById('form_complaint');
        var button = document.getElementById('complaint-button');
        var textarea = document.getElementById('complaint_text');
        var topicInput = document.getElementById('form_complaint_topic_id');
        var closeButton = modal ? modal.querySelector('.complaint-close') : null;
        var cancelButton = modal ? modal.querySelector('.complaint-cancel') : null;

        if (!modal || !form || !button || !topicInput) {
            return;
        }

        function isOpen() {
            return modal.classList.contains('is-open');
        }

        function openModal(topicId) {
            topicInput.value = String(parseInt(topicId, 10) || 0);
            modal.classList.add('is-open');
            modal.setAttribute('aria-hidden', 'false');
            if (overlay) {
                overlay.hidden = false;
                overlay.classList.add('is-open');
            }
            if (textarea) {
                window.setTimeout(function () {
                    textarea.focus();
                }, 0);
            }
        }

        function closeModal() {
            if (!isOpen()) {
                return;
            }
            modal.classList.remove('is-open');
            modal.setAttribute('aria-hidden', 'true');
            if (overlay) {
                overlay.classList.remove('is-open');
                overlay.hidden = true;
            }
            if (button && button.offsetParent !== null) {
                button.focus();
            }
        }

        function showMessage(type, title, message) {
            if (window.ls && window.ls.msg && typeof window.ls.msg[type] === 'function') {
                window.ls.msg[type](title || null, message || '');
                return;
            }
            if (message) {
                window.alert((title ? title + ': ' : '') + message);
            }
        }

        function sendComplaint() {
            var buttons = form.querySelectorAll('button');
            var i;
            for (i = 0; i < buttons.length; i++) {
                buttons[i].disabled = true;
            }

            var url = (window.aRouter && window.aRouter['complaint'])
                ? window.aRouter['complaint'] + 'ajax_complaint/'
                : '/complaint/ajax_complaint/';
            var data = new FormData(form);
            if (window.LIVESTREET_SECURITY_KEY) {
                data.set('security_ls_key', window.LIVESTREET_SECURITY_KEY);
            }

            window.fetch(url, {
                method: 'POST',
                body: data,
                credentials: 'same-origin',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
                .then(function (response) {
                    if (!response.ok) {
                        throw new Error('HTTP ' + response.status);
                    }
                    return response.json();
                })
                .then(function (result) {
                    for (i = 0; i < buttons.length; i++) {
                        buttons[i].disabled = false;
                    }
                    if (result && result.bStateError) {
                        showMessage('error', result.sMsgTitle, result.sMsg);
                        return;
                    }
                    closeModal();
                    button.style.display = 'none';
                    if (textarea) {
                        textarea.value = '';
                    }
                    if (result) {
                        showMessage('notice', result.sMsgTitle, result.sMsg);
                    }
                })
                .catch(function () {
                    for (i = 0; i < buttons.length; i++) {
                        buttons[i].disabled = false;
                    }
                    showMessage('error', '', 'Не удалось отправить жалобу. Попробуйте позже.');
                });
        }

        button.addEventListener('click', function () {
            openModal(button.getAttribute('data-topic-id'));
        });

        form.addEventListener('submit', function (event) {
            event.preventDefault();
            sendComplaint();
        });

        if (closeButton) {
            closeButton.addEventListener('click', closeModal);
        }
        if (cancelButton) {
            cancelButton.addEventListener('click', closeModal);
        }
        if (overlay) {
            overlay.addEventListener('click', closeModal);
        }

        document.addEventListener('keydown', function (event) {
            if ((event.key === 'Escape' || event.key === 'Esc' || event.keyCode === 27) && isOpen()) {
                event.preventDefault();
                closeModal();
            }
        });

        window.ls = window.ls || {};
        window.ls.complaint = window.ls.complaint || {};
        window.ls.complaint.sendComplaint = sendComplaint;
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initComplaint);
    } else {
        initComplaint();
    }
})();
