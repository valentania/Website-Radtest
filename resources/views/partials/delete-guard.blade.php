<style>
    .btn:disabled { opacity: .5; cursor: not-allowed; }
</style>
<script>
    (function () {
        const pass = document.getElementById('del-pass');
        const btn = document.getElementById('del-btn');
        if (!pass || !btn) return;
        const sync = function () { btn.disabled = pass.value.trim() === ''; };
        pass.addEventListener('input', sync);
        sync();
    })();
</script>
