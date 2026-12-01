<style>
    .pw-wrap { position: relative; }
    .pw-wrap input { padding-right: 64px !important; }
    .pw-toggle { position: absolute; right: 8px; top: 50%; transform: translateY(-50%); background: none; border: 0; color: var(--primary); font: inherit; font-size: 12px; font-weight: 500; cursor: pointer; padding: 4px 6px; }
    .pw-toggle:hover { text-decoration: underline; }
</style>
<script>
(function () {
    document.querySelectorAll('.form-box input[type="password"]').forEach(function (input) {
        var wrap = document.createElement('div');
        wrap.className = 'pw-wrap';
        input.parentNode.insertBefore(wrap, input);
        wrap.appendChild(input);

        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'pw-toggle';
        btn.textContent = 'Show';
        btn.setAttribute('aria-label', 'Show password');
        btn.addEventListener('click', function () {
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.textContent = show ? 'Hide' : 'Show';
            btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        });
        wrap.appendChild(btn);
    });
})();
</script>
