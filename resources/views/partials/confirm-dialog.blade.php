<style>
    dialog#confirm-dialog { border: 0; border-radius: 16px; padding: 0; width: min(420px, 92vw); box-shadow: 0 20px 50px rgba(15,23,42,.25); font-family: 'Poppins', sans-serif; }
    dialog#confirm-dialog::backdrop { background: rgba(15,23,42,.45); }
    .cd-body { padding: 24px; }
    .cd-body h3 { margin: 0 0 8px; font-size: 18px; font-weight: 600; color: var(--text); }
    .cd-body p { margin: 0; font-size: 14px; color: var(--text-muted); line-height: 1.5; }
    .cd-actions { display: flex; justify-content: flex-end; gap: 10px; padding: 0 24px 22px; }
    .btn-danger { background: var(--error); }
    .btn-danger:hover { background: #DC2626; }
</style>
<dialog id="confirm-dialog">
    <div class="cd-body">
        <h3 id="cd-title">Konfirmasi</h3>
        <p id="cd-text"></p>
    </div>
    <div class="cd-actions">
        <button type="button" class="btn btn-secondary" id="cd-cancel">Cancel</button>
        <button type="button" class="btn btn-danger" id="cd-ok">Ya, lanjutkan</button>
    </div>
</dialog>
<script>
    (function () {
        const dlg = document.getElementById('confirm-dialog');
        let pending = null;
        document.addEventListener('submit', function (e) {
            const f = e.target;
            if (!f.dataset || !f.dataset.confirm || f.dataset.confirmed === '1') return;
            e.preventDefault();
            pending = f;
            document.getElementById('cd-title').textContent = f.dataset.confirmTitle || 'Konfirmasi';
            document.getElementById('cd-text').textContent = f.dataset.confirm;
            document.getElementById('cd-ok').textContent = f.dataset.confirmOk || 'Ya, lanjutkan';
            dlg.showModal();
        });
        document.getElementById('cd-cancel').addEventListener('click', function () { pending = null; dlg.close(); });
        document.getElementById('cd-ok').addEventListener('click', function () {
            if (pending) { const f = pending; pending = null; f.dataset.confirmed = '1'; dlg.close(); f.submit(); }
        });
    })();
</script>
