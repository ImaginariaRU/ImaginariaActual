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
    var el = e.target.closest ? e.target.closest('[data-confirm]') : null;
    if (el && el.tagName !== 'FORM' && !window.confirm(el.dataset.confirm)) {
        e.preventDefault();
    }
}, true);
document.addEventListener('change', function (e) {
    var el = e.target;
    if (!el || !el.dataset || !el.dataset.checkAll) return;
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
