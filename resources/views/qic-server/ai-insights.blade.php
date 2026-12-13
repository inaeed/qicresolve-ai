<style>
    .qic-insight-grid { display: grid; grid-template-columns: minmax(0, 2fr) minmax(220px, 1fr); gap: 14px; align-items: start; }
    .qic-insight-dates { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
    .qic-app #workspace .qic-insight-question textarea { min-height: 76px; }
    .qic-app .qic-insight-prompts { background: linear-gradient(140deg, #102d44, #086777); }
    .qic-insight-prompts ul { display: grid; gap: 8px; list-style: none; padding: 0; margin: 0; }
    .qic-insight-prompts .qic-button { justify-content: start; width: 100%; text-align: left; }
    .qic-insight-status { margin: 10px 0 0; }
    .qic-insight-status:empty { display: none; }
    .qic-insight-answer { padding: 14px; background: #f0f8f8; border-inline-start: 3px solid #08758a; border-radius: 8px; white-space: pre-wrap; overflow-wrap: anywhere; }
    .qic-insight-references { display: flex; gap: 6px; flex-wrap: wrap; }
    .qic-insight-reference-block:has(nav:empty) { display: none; }
    @media (max-width: 760px) { .qic-insight-grid { grid-template-columns: minmax(0, 1fr); } }
    @media (max-width: 440px) { .qic-insight-dates { grid-template-columns: minmax(0, 1fr); } }
</style>
<div class="qic-insight-grid">
<section class="qic-card">
    <h2>Analisis Issue dan SLA</h2>
    <p class="qic-small qic-muted">Periode mengikuti tanggal pembuatan issue. Evaluasi SLA simulasi mengacu pada aturan dan riwayat audit.</p>
    <form
        id="qic-insight-form"
        action="{{ route('qic.quality.insight') }}"
        method="POST"
    >
        @csrf

        <div class="qic-insight-dates">
        <label class="qic-field">
            Dari tanggal
            <input
                type="date"
                name="from"
                value="{{ now('Asia/Jakarta')->startOfMonth()->toDateString() }}"
                required
            >
        </label>

        <label class="qic-field">
            Sampai tanggal
            <input
                type="date"
                name="to"
                value="{{ now('Asia/Jakarta')->toDateString() }}"
                required
            >
        </label>

        </div>
        <label class="qic-field qic-insight-question">
            Pertanyaan
            <textarea
                name="question"
                maxlength="1000"
                required
                placeholder="Contoh: Issue mana yang memiliki pelanggaran SLA dan perlu ditindaklanjuti?"
            ></textarea>
        </label>

        <button type="submit" class="qic-button">
            Tanya AI
        </button>
    </form>

    <p id="qic-insight-status" class="qic-small qic-insight-status" role="status" aria-live="polite"></p>
</section>
<aside class="qic-card qic-insight-prompts qic-on-dark" aria-labelledby="qic-insight-prompt-title">
    <h2 id="qic-insight-prompt-title">Pertanyaan Cepat</h2>
    <ul>
        <li><button type="button" class="qic-button qic-secondary" data-insight-prompt="Issue mana yang melanggar SLA dan masih perlu ditindaklanjuti?">Pelanggaran SLA</button></li>
        <li><button type="button" class="qic-button qic-secondary" data-insight-prompt="Jenis defect apa yang paling sering dilaporkan pada periode ini?">Defect yang Sering Muncul</button></li>
        <li><button type="button" class="qic-button qic-secondary" data-insight-prompt="Ringkas status penanganan issue dan tahapan yang perlu perhatian Quality.">Ringkasan Penanganan</button></li>
    </ul>
</aside>
</div>

<section class="qic-card" id="qic-insight-result" hidden>
    <h2>Jawaban Assistant</h2>
    <p id="qic-insight-answer" class="qic-insight-answer"></p>
    <div class="qic-insight-reference-block">
        <h3>Issue Referensi</h3>
        <nav class="qic-insight-references" id="qic-insight-references" aria-label="Issue referensi"></nav>
    </div>
</section>

<script>
(() => {
    const form = document.getElementById('qic-insight-form');
    if (!form || form.dataset.bound) return;
    form.dataset.bound = 'true';

    const button = form.querySelector('button[type="submit"]');
    const status = document.getElementById('qic-insight-status');
    const result = document.getElementById('qic-insight-result');
    const answer = document.getElementById('qic-insight-answer');
    const references = document.getElementById('qic-insight-references');

    const question = form.elements.namedItem('question');
    document.querySelectorAll('[data-insight-prompt]').forEach(prompt => {
        prompt.addEventListener('click', () => {
            question.value = prompt.dataset.insightPrompt;
            question.focus();
        });
    });

    form.addEventListener('submit', async event => {
        event.preventDefault();

        button.disabled = true;
        status.classList.remove('qic-error');
        result.hidden = true;
        references.replaceChildren();
        status.textContent = 'Sedang membaca data dan menyusun jawaban…';

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': form.elements.namedItem('_token').value,
                },
                body: new FormData(form),
            });

            const data = await response.json();

            if (!response.ok) {
                throw new Error(
                    Object.values(data.errors || {}).flat()[0]
                    || data.message
                    || 'Permintaan belum berhasil.'
                );
            }

            // Gunakan teks, bukan HTML dari AI.
            answer.textContent = data.answer;

            for (const reference of data.references || []) {
                const link = document.createElement('a');
                link.textContent = reference.code;
                link.href = reference.url;
                link.className = 'qic-button qic-secondary qic-small-button';
                references.append(link);
            }

            result.hidden = false;
            status.textContent =
                `Jawaban berdasarkan ${data.issue_count} issue `
                + 'pada periode yang dipilih. '
                + 'Rekomendasi perlu ditinjau Quality.';
        } catch (error) {
            status.classList.add('qic-error');
            status.textContent = error instanceof SyntaxError
                ? 'Respons server tidak valid. Muat ulang halaman.'
                : error.message;
        } finally {
            button.disabled = false;
        }
    });
})();
</script>