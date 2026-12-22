<script>
(function () {
    // 1. Ikon mata untuk semua kolom password
    var eye = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg>';
    var eyeOff = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.94 10.94 0 0 1 12 19c-7 0-11-7-11-7a19.77 19.77 0 0 1 5.06-5.94M9.9 4.24A10.9 10.9 0 0 1 12 4c7 0 11 7 11 7a19.86 19.86 0 0 1-3.17 4.19M14.12 14.12a3 3 0 1 1-4.24-4.24"/><path d="M1 1l22 22"/></svg>';
    document.querySelectorAll('input[type=password]').forEach(function (input) {
        if (input.closest('.pw-field')) { return; }
        var wrap = document.createElement('div');
        wrap.className = 'pw-field';
        input.parentNode.insertBefore(wrap, input);
        wrap.appendChild(input);
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'pw-toggle';
        btn.setAttribute('aria-label', 'Tampilkan password');
        btn.setAttribute('aria-pressed', 'false');
        btn.innerHTML = eye;
        btn.addEventListener('click', function () {
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.innerHTML = show ? eyeOff : eye;
            btn.setAttribute('aria-pressed', show ? 'true' : 'false');
            btn.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
            input.focus();
        });
        wrap.appendChild(btn);
    });

    // 2. Tombol menu di HP
    document.querySelectorAll('[data-toggle]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var target = document.querySelector(btn.getAttribute('data-toggle'));
            if (!target) { return; }
            var open = target.classList.toggle('open');
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    });

    // 3. Tabel menjadi kartu di HP: isi label kolom otomatis dari judul kolom
    document.querySelectorAll('.table-wrap table').forEach(function (table) {
        var headRow = null, labels = [];
        table.querySelectorAll('tr').forEach(function (tr) {
            var ths = tr.querySelectorAll('th');
            if (ths.length && !headRow) {
                headRow = tr;
                tr.classList.add('hdr');
                labels = Array.prototype.map.call(ths, function (th) { return th.textContent.trim(); });
            }
        });
        if (!headRow) { return; }
        table.classList.add('rt');
        table.querySelectorAll('tr').forEach(function (tr) {
            if (tr === headRow) { return; }
            var i = 0;
            Array.prototype.forEach.call(tr.children, function (td) {
                if (td.tagName !== 'TD') { return; }
                td.setAttribute('data-label', labels[i] || '');
                i += td.colSpan || 1;
            });
        });
    });
})();
</script>
