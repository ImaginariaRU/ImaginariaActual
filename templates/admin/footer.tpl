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
</script>
</body>
</html>
