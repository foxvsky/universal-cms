<script id="cms-media-paste">
(function () {
    document.addEventListener('paste', function (e) {
        var files = e.clipboardData && e.clipboardData.files ? Array.from(e.clipboardData.files) : [];
        if (!files.length) return;
        var target = e.target;
        var editable = target && ((target.tagName === 'INPUT' && target.type === 'text') || target.tagName === 'TEXTAREA' || target.isContentEditable);
        if (editable) return;
        var roots = Array.from(document.querySelectorAll('.filepond--root'));
        if (!roots.length) return;
        var root = null;
        if (target && target.closest) {
            var near = target.closest('.filepond--root');
            if (near) root = near;
        }
        if (!root) root = roots[0];
        if (!root) return;
        var pond = null;
        try { if (window.FilePond && typeof window.FilePond.find === 'function') pond = window.FilePond.find(root); } catch (err) {}
        if (pond && typeof pond.addFile === 'function') {
            e.preventDefault();
            files.forEach(function (f) { pond.addFile(f); });
            return;
        }
        var form = root.closest('form');
        var input = (form ? form.querySelector('input[type="file"]') : null) || root.querySelector('input[type="file"]');
        if (input) {
            e.preventDefault();
            var dt = new DataTransfer();
            files.forEach(function (f) { dt.items.add(f); });
            input.files = dt.files;
            input.dispatchEvent(new Event('input', { bubbles: true }));
            input.dispatchEvent(new Event('change', { bubbles: true }));
        }
    });
})();
</script>
@vite('resources/js/admin-editor.js')
