<script>
    (() => {
        document.querySelectorAll('table[data-qic-page-size]').forEach(table => {
            const size = Number(table.dataset.qicPageSize);
            const rows = Array.from(table.tBodies[0]?.rows ?? []);
            if (!Number.isInteger(size) || size < 1 || rows.length <= size) return;

            const lastPage = Math.ceil(rows.length / size);
            const nav = document.createElement('nav');
            nav.className = 'qic-issue-pages';
            nav.setAttribute('aria-label', 'Paginasi tabel');
            const status = document.createElement('span');
            status.className = 'qic-small qic-muted';
            status.setAttribute('aria-live', 'polite');
            const controls = document.createElement('div');
            controls.className = 'qic-inline-actions';
            const previous = document.createElement('button');
            const next = document.createElement('button');
            for (const [button, label, glyph] of [[previous, 'Halaman sebelumnya', '‹'], [next, 'Halaman berikutnya', '›']]) {
                button.type = 'button';
                button.className = 'qic-button qic-secondary qic-small-button';
                button.setAttribute('aria-label', label);
                button.textContent = glyph;
                controls.append(button);
            }

            let page = 1;
            const render = () => {
                rows.forEach((row, index) => { row.hidden = Math.floor(index / size) + 1 !== page; });
                status.textContent = 'Halaman ' + page + ' dari ' + lastPage + ' · ' + rows.length + ' baris';
                previous.disabled = page === 1;
                next.disabled = page === lastPage;
            };
            previous.addEventListener('click', () => { page--; render(); if (previous.disabled) next.focus(); });
            next.addEventListener('click', () => { page++; render(); if (next.disabled) previous.focus(); });
            nav.append(status, controls);
            (table.closest('.qic-table-scroll') ?? table).after(nav);
            render();
        });
    })();
</script>
