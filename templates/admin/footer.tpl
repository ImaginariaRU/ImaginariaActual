        </div>
    </main>
</div>
<script>
document.addEventListener('submit', function (e) {
    var form = e.target;
    if (form && form.dataset && form.dataset.confirm) {
        if (!window.confirm(form.dataset.confirm)) {
            e.preventDefault();
        }
    }
}, true);
document.addEventListener('click', function (e) {
    var codeBtn = e.target.closest ? e.target.closest('.js-code-edit') : null;
    if (codeBtn) {
        var codeForm = codeBtn.closest('form');
        var codeArea = codeForm ? codeForm.querySelector('textarea[name="code"]') : null;
        if (!codeArea) {
            return;
        }
        if (codeArea.readOnly) {
            codeArea.readOnly = false;
            codeArea.focus();
            codeBtn.textContent = 'Сохранить';
            codeBtn.classList.add('adm-btn-primary');
            var codeField = codeForm.closest('fieldset');
            if (codeField) {
                codeField.classList.add('is-editing');
            }
        } else {
            codeForm.submit();
        }
        return;
    }
    var preset = e.target.closest ? e.target.closest('.js-date-preset') : null;
    if (preset) {
        var presetForm = preset.closest('form');
        if (presetForm) {
            var dateFrom = presetForm.querySelector('input[name="date_from"]');
            var dateTo = presetForm.querySelector('input[name="date_to"]');
            if (dateFrom) {
                dateFrom.value = preset.dataset.dateFrom || '';
            }
            if (dateTo) {
                dateTo.value = preset.dataset.dateTo || '';
            }
            presetForm.submit();
        }
        return;
    }
    var el = e.target.closest ? e.target.closest('[data-confirm]') : null;
    if (el && el.tagName !== 'FORM' && !window.confirm(el.dataset.confirm)) {
        e.preventDefault();
    }
}, true);
document.addEventListener('change', function (e) {
    var el = e.target;
    if (!el || !el.dataset || !el.dataset.checkAll) {
        if (el && el.classList && el.classList.contains('js-tag-delete-reveal')) {
            var tagLabel = el.closest ? el.closest('label') : null;
            var tagForm = el.closest ? el.closest('form') : null;
            if (tagLabel) {
                tagLabel.style.display = 'none';
            }
            if (tagForm) {
                var tagButton = tagForm.querySelector('button[type=submit]');
                if (tagButton) {
                    tagButton.style.display = '';
                }
            }
        }
        return;
    }
    var form = document.getElementById(el.dataset.checkAll);
    if (!form) return;
    form.querySelectorAll('input[type=checkbox][name="ids[]"]').forEach(function (cb) {
        cb.checked = el.checked;
    });
});
</script>
<script>
window.ADMIN_FLASH_MESSAGES = {
    notice: {json var=$aMsgNotice},
    error: {json var=$aMsgError}
};
</script>
<script src="{cfg name='path.root.web'}/templates/admin/assets/admin-notify.js"></script>
</body>
</html>
