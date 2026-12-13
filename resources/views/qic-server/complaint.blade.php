<style>
    .qic-defect-preview { max-width: 480px; margin: 12px 0; }
    .qic-defect-preview > div { position: relative; }
    .qic-defect-preview img { display: block; width: 100%; height: auto; }
    .qic-defect-preview svg { position: absolute; inset: 0; width: 100%; height: 100%; pointer-events: none; }
    .qic-defect-preview rect { fill: none; stroke: #facc15; stroke-width: 2; vector-effect: non-scaling-stroke; }
    .qic-preview-image-link { display: block; width: 100%; cursor: zoom-in; border: 0; border-radius: 8px; background: transparent; padding: 0; }
    #qic-evidence-lightbox { width: min(840px, calc(100vw - 32px)); padding: 14px; }
    .qic-evidence-lightbox::backdrop { background: rgb(238 247 249 / 36%); }
    #qic-evidence-lightbox img { display: block; width: 100%; height: auto; max-height: 64dvh; object-fit: contain; }
</style>
<section class="qic-card"><h2>{{ $issue ? 'Lengkapi Complaint' : 'Data Complaint' }}</h2>
<form id="qic-complaint-form" method="POST" action="{{ route('qic.complaints.store') }}" enctype="multipart/form-data">@csrf<input type="hidden" name="workspace" value="{{ $qicRole }}"><input type="hidden" name="code" value="{{ $issue?->code }}">
<div class="qic-form-grid">
@foreach(['material'=>'Material / Part Number','material_name'=>'Nama material','batch'=>'Batch / Lot','defect'=>'Jenis defect (ketik manual)'] as $name=>$label)
<label class="qic-field">{{ $label }}<input name="{{ $name }}" value="{{ old($name,$issue?->$name) }}" maxlength="200" @required(in_array($name,['material','defect']))></label>
@endforeach
<label class="qic-field">Waktu kejadian<input type="datetime-local" name="occurred_at" value="{{ old('occurred_at',$issue?->occurred_at?->format('Y-m-d\TH:i') ?? now()->format('Y-m-d\TH:i')) }}" required></label>
<label class="qic-field">Jumlah reject<input type="number" name="quantity" min="1" max="1000000" value="{{ old('quantity',$issue?->quantity ?? 1) }}" required></label>
<label class="qic-field">Prioritas<select name="priority">@foreach(['Normal','Tinggi'] as $p)<option @selected(old('priority',$issue?->priority)===$p)>{{ $p }}</option>@endforeach</select></label>
<label class="qic-field qic-wide">Deskripsi temuan<textarea name="description" maxlength="5000" required>{{ old('description',$issue?->description) }}</textarea></label>
@unless($issue)
<div class="qic-wide">
    <button type="button" class="qic-button" id="qic-notify-duplicate" hidden>Beri Tahu Issue Asal</button>
    <p id="qic-duplicate-result" class="qic-small qic-error" role="status" @if (! $errors->has('batch')) hidden @endif>{{ $errors->first('batch') }}</p>
</div>
@endunless
</div>
<div class="qic-actions">
    <button type="button" class="qic-button qic-secondary" id="qic-open-evidence">Unggah Bukti</button>
    <button type="button" class="qic-button qic-secondary" id="qic-read-evidence">Baca Evidence dengan AI</button>
</div>
<div id="qic-attached-evidence" class="qic-evidence-grid" aria-label="Bukti terlampir" aria-live="polite" hidden>
    <div class="qic-evidence-card" data-attached-evidence="defect_photo" hidden>
        <strong>Foto defect</strong>
        <div data-thumbnail-content></div>
    </div>
    <div class="qic-evidence-card" data-attached-evidence="label_photo" hidden>
        <strong>Label material</strong>
        <div data-thumbnail-content></div>
    </div>
</div>
<figure class="qic-defect-preview" id="qic-defect-preview" hidden>
    <div><img alt="Foto defect dengan area usulan deteksi"><svg aria-hidden="true" viewBox="0 0 1 1" preserveAspectRatio="none"></svg></div>
    <figcaption class="qic-small"></figcaption>
</figure>
<p id="qic-extraction-status" class="qic-small" role="status" aria-live="polite" hidden></p>

<input hidden type="file" name="defect_photo">
<input hidden type="file" name="label_photo">
<dialog class="qic-modal" id="qic-evidence-review" aria-labelledby="qic-evidence-title">
    <div class="qic-modal-head">
        <h2 id="qic-evidence-title">Unggah Bukti Issue</h2>
        <button type="button" class="qic-close" data-evidence-cancel aria-label="Tutup">×</button>
    </div>
    <div class="qic-upload-grid">
        <div class="qic-upload">
            <label class="qic-field">Foto defect
                <input type="file" data-evidence-field="defect_photo" accept="image/jpeg,image/png,image/webp">
            </label>
            <div data-evidence-preview="defect_photo"></div>
        </div>
        <div class="qic-upload">
            <label class="qic-field">Label material
                <input type="file" data-evidence-field="label_photo" accept="image/jpeg,image/png,image/webp,application/pdf">
            </label>
            <div data-evidence-preview="label_photo"></div>
        </div>
    </div>
    <p class="qic-small qic-muted">Maksimal 5 MiB per berkas.</p>
    <p id="qic-evidence-error" class="qic-error" role="alert" hidden></p>
    <div class="qic-actions">
        <button type="button" class="qic-button qic-secondary" data-evidence-cancel>Batal</button>
        <button type="button" class="qic-button" id="qic-attach-evidence">Lampirkan Bukti</button>
    </div>
</dialog>
<div class="qic-actions"><button type="submit" name="submit" value="draft" class="qic-button qic-secondary">Simpan Draft</button><button type="submit" name="submit" value="submit" class="qic-button">Kirim Complaint</button></div>
</form>
<dialog class="qic-modal qic-evidence-lightbox" id="qic-evidence-lightbox" aria-labelledby="qic-lightbox-title">
    <div class="qic-modal-head">
        <h2 id="qic-lightbox-title">Pratinjau Foto Bukti</h2>
        <button type="button" class="qic-close" aria-label="Tutup pratinjau">×</button>
    </div>
    <img alt="">
</dialog>
<script>
(() => {
    const form = document.getElementById('qic-complaint-form');
    const button = document.getElementById('qic-read-evidence');
    const status = document.getElementById('qic-extraction-status');

    if (!form || !button || button.dataset.aiBound) return;

    const openEvidence = document.getElementById('qic-open-evidence');
    const duplicateResult = document.getElementById('qic-duplicate-result');

    if (duplicateResult) {
        const notify = document.getElementById('qic-notify-duplicate');
        const keys = ['material', 'batch', 'defect', 'occurred_at'];
        const submitButtons = [...form.querySelectorAll('[type="submit"]')];
        let candidate = null;
        let timer;
        let revision = 0;

        function showDuplicateMessage(message, warning = true) {
            duplicateResult.textContent = message;
            duplicateResult.classList.toggle('qic-error', warning);
            duplicateResult.classList.toggle('qic-muted', !warning);
            duplicateResult.hidden = !message;
        }

        async function sendCheck(notifyCode) {
            const data = new FormData();
            keys.forEach(name => data.append(name, form.elements.namedItem(name).value.trim()));
            data.append('workspace', form.elements.namedItem('workspace').value);
            if (notifyCode) data.append('notify_code', notifyCode);

            const response = await fetch(@json(route('qic.complaints.check-duplicate')), {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': form.elements.namedItem('_token').value,
                },
                body: data,
            });
            const payload = await response.json();
            if (!response.ok) {
                throw new Error(Object.values(payload.errors ?? {}).flat().join(' ') || 'Pengecekan otomatis belum berhasil.');
            }
            return payload;
        }

        function scheduleCheck() {
            clearTimeout(timer);
            const currentRevision = ++revision;
            candidate = null;
            notify.hidden = true;
            submitButtons.forEach(control => { control.disabled = false; });
            showDuplicateMessage('');
            if (!keys.every(name => {
                const input = form.elements.namedItem(name);
                return input.validity.valid && input.value.trim();
            })) return;

            timer = setTimeout(async () => {
                try {
                    const payload = await sendCheck();
                    if (currentRevision !== revision) return;
                    candidate = payload.code;
                    if (!candidate) return;

                    showDuplicateMessage('Issue ini sudah pernah dilaporkan (' + candidate + ').');
                    notify.hidden = false;
                    submitButtons.forEach(control => { control.disabled = true; });
                } catch {
                    if (currentRevision !== revision) return;
                    showDuplicateMessage('Cek otomatis belum berhasil. Sistem akan memeriksa lagi saat complaint disimpan.', false);
                }
            }, 450);
        }

        keys.forEach(name => {
            const input = form.elements.namedItem(name);
            input.addEventListener('input', scheduleCheck);
            input.addEventListener('change', scheduleCheck);
        });
        scheduleCheck();

        notify.addEventListener('click', async () => {
            if (!candidate) return;
            const currentRevision = revision;
            notify.disabled = true;
            try {
                const payload = await sendCheck(candidate);
                if (currentRevision !== revision) return;
                notify.hidden = true;
                showDuplicateMessage('Issue ini sudah pernah dilaporkan (' + payload.code + '). Pemberitahuan sudah tercatat.');
            } catch (error) {
                if (currentRevision === revision) showDuplicateMessage(error.message);
            } finally {
                notify.disabled = false;
            }
        });
    }

    button.dataset.aiBound = 'true';

    const dialog = document.getElementById('qic-evidence-review');
    const lightbox = document.getElementById('qic-evidence-lightbox');
    const lightboxImage = lightbox.querySelector('img');
    lightbox.querySelector('button').addEventListener('click', () => lightbox.close());
    lightbox.addEventListener('click', event => {
        if (event.target !== lightbox) return;
        const bounds = lightbox.getBoundingClientRect();
        if (event.clientX < bounds.left || event.clientX > bounds.right ||
            event.clientY < bounds.top || event.clientY > bounds.bottom) {
            lightbox.close();
        }
    });
    lightbox.addEventListener('close', () => lightboxImage.removeAttribute('src'));
    const attached = document.getElementById('qic-attached-evidence');
    const evidenceError = document.getElementById('qic-evidence-error');
    const pickers = [...dialog.querySelectorAll('[data-evidence-field]')];
    const previews = new Map();
    const attachedPreviews = new Map();
    const acceptedImages = ['image/jpeg', 'image/png', 'image/webp'];

    function preview(picker) {
        const name = picker.dataset.evidenceField;
        const selected = picker.files[0] ?? form.elements.namedItem(name).files[0];
        const container = dialog.querySelector('[data-evidence-preview="' + name + '"]');
        renderPreview(container, selected, previews, name);
    }

    function renderPreview(container, selected, urls, name) {
        if (urls.has(name)) URL.revokeObjectURL(urls.get(name));
        urls.delete(name);
        container.replaceChildren();
        if (!selected) return;

        const filename = document.createElement('p');
        filename.className = 'qic-small';
        filename.textContent = selected.name;
        container.append(filename);

        const isImage = acceptedImages.includes(selected.type);
        if (!isImage && selected.type !== 'application/pdf') return;
        const url = URL.createObjectURL(selected);
        urls.set(name, url);

        if (isImage) {
            const trigger = document.createElement('button');
            trigger.type = 'button';
            trigger.className = 'qic-preview-image-link';
            trigger.setAttribute('aria-label', 'Perbesar foto: ' + selected.name);
            const image = document.createElement('img');
            image.className = 'qic-photo';
            image.alt = 'Pratinjau ' + selected.name;
            image.src = url;
            trigger.append(image);
            trigger.addEventListener('click', () => {
                lightboxImage.src = url;
                lightboxImage.alt = selected.name;
                lightbox.showModal();
            });
            container.append(trigger);
        } else {
            const link = document.createElement('a');
            link.href = url;
            link.target = '_blank';
            link.rel = 'noopener';
            link.textContent = 'Pratinjau PDF';
            container.append(link);
        }
    }

    openEvidence.addEventListener('click', () => {
        evidenceError.hidden = true;
        pickers.forEach(preview);
        dialog.showModal();
    });

    pickers.forEach(picker => picker.addEventListener('change', () => {
        evidenceError.hidden = true;
        preview(picker);
    }));
    dialog.querySelectorAll('[data-evidence-cancel]').forEach(control => {
        control.addEventListener('click', () => dialog.close());
    });
    dialog.addEventListener('cancel', event => {
        event.preventDefault();
        dialog.close();
    });
    dialog.addEventListener('close', () => {
        pickers.forEach(picker => { picker.value = ''; });
        previews.forEach(url => URL.revokeObjectURL(url));
        previews.clear();
    });
    dialog.addEventListener('keydown', event => {
        if (event.key === 'Enter' && event.target.matches('input[type="file"]')) {
            event.preventDefault();
            event.target.click();
        }
    });

    document.getElementById('qic-attach-evidence').addEventListener('click', () => {
        const invalid = pickers.find(picker => {
            const file = picker.files[0];
            const supportsPdf = picker.dataset.evidenceField === 'label_photo';
            return file && (file.size > 5 * 1024 * 1024 ||
                (!acceptedImages.includes(file.type) && !(supportsPdf && file.type === 'application/pdf')));
        });
        if (invalid) {
            evidenceError.textContent = 'Periksa jenis berkas dan ukuran maksimal 5 MiB.';
            evidenceError.hidden = false;
            invalid.focus();
            return;
        }

        pickers.forEach(picker => {
            const file = picker.files[0];
            if (!file) return;
            const input = form.elements.namedItem(picker.dataset.evidenceField);
            const transfer = new DataTransfer();
            transfer.items.add(file);
            input.files = transfer.files;
            input.dispatchEvent(new Event('change', { bubbles: true }));
        });
        let hasAttached = false;
        attached.querySelectorAll('[data-attached-evidence]').forEach(card => {
            const name = card.dataset.attachedEvidence;
            const file = form.elements.namedItem(name).files[0];
            renderPreview(card.querySelector('[data-thumbnail-content]'), file, attachedPreviews, name);
            card.hidden = !file;
            hasAttached = hasAttached || Boolean(file);
        });
        attached.hidden = !hasAttached;
        if (hasAttached) status.hidden = true;
        dialog.close();
    });

    // Mencegah hasil AI menimpa perubahan pengguna saat proses berlangsung.
    const fields = [
        'material', 'material_name', 'batch', 'defect', 'description'
    ];
    const edited = new Set();

    fields.forEach(name => {
        form.elements.namedItem(name)?.addEventListener('input', () => {
            edited.add(name);
        });
    });

    const detectionPreview = document.getElementById('qic-defect-preview');
    const detectionImage = detectionPreview.querySelector('img');
    const detectionOverlay = detectionPreview.querySelector('svg');
    const detectionCaption = detectionPreview.querySelector('figcaption');
    let detectionUrl;

    function clearDetections() {
        if (detectionUrl) URL.revokeObjectURL(detectionUrl);
        detectionUrl = undefined;
        detectionImage.removeAttribute('src');
        detectionOverlay.replaceChildren();
        detectionPreview.hidden = true;
    }

    form.elements.namedItem('defect_photo').addEventListener('change', clearDetections);

    function showDetections(file, detections) {
        clearDetections();
        if (!Array.isArray(detections) || !detections.length) return;

        for (const detection of detections) {
            const [x1, y1, x2, y2] = detection.box;
            const box = document.createElementNS('http://www.w3.org/2000/svg', 'rect');
            box.setAttribute('x', x1);
            box.setAttribute('y', y1);
            box.setAttribute('width', x2 - x1);
            box.setAttribute('height', y2 - y1);
            detectionOverlay.append(box);
        }

        detectionCaption.textContent = 'Usulan deteksi: ' + [...new Set(detections.map(item => item.label))].join(', ');
        detectionUrl = URL.createObjectURL(file);
        detectionImage.src = detectionUrl;
        detectionPreview.hidden = false;
    }

    button.addEventListener('click', async () => {
        status.hidden = false;
        const defect = form.elements.namedItem('defect_photo').files[0];
        const label = form.elements.namedItem('label_photo').files[0];

        if (!defect || !label) {
            status.textContent = 'Pilih foto defect dan label material terlebih dahulu.';
            return;
        }

        const data = new FormData();

        data.append('_token', form.elements.namedItem('_token').value);
        data.append('defect_photo', defect);
        data.append('label_photo', label);

        button.disabled = true;
        button.textContent = 'Sedang membaca evidence…';
        status.textContent = 'Mohon tunggu. Form tetap bisa diisi manual.';

        try {
            const response = await fetch(
                @json(route('qic.complaints.extract-evidence')),
                {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                    },
                    body: data,
                    credentials: 'same-origin',
                }
            );

            const result = await response.json();

            if (!response.ok) {
                const validationMessage = result.errors
                    ? Object.values(result.errors).flat().join(' ')
                    : null;

                throw new Error(
                    validationMessage
                    || result.message
                    || 'Pembacaan evidence gagal.'
                );
            }

            // Abaikan hasil jika evidence sudah diganti saat AI bekerja.
            if (
                form.elements.namedItem('defect_photo').files[0] !== defect
                || form.elements.namedItem('label_photo').files[0] !== label
            ) {
                status.textContent =
                    'Evidence berubah. Klik Baca Evidence kembali untuk foto terbaru.';
                return;
            }

            showDetections(defect, result.fields?.detections);
            let filled = 0;

            fields.forEach(name => {
                const input = form.elements.namedItem(name);
                const value = result.fields?.[name];

                if (
                    input
                    && !input.value.trim()
                    && !edited.has(name)
                    && typeof value === 'string'
                    && value.trim()
                ) {
                    input.value = value.trim();
                    input.dispatchEvent(new Event('change', { bubbles: true }));
                    filled++;
                }
            });

            const notes = result.fields?.notes || '';

            status.textContent =
                `${filled} kolom kosong diisi dari usulan AI. `
                + 'Periksa dan koreksi semua isian. '
                + notes;
        } catch (error) {
            status.textContent = error instanceof SyntaxError
                ? 'Server belum mengembalikan hasil yang valid. Coba muat ulang halaman.'
                : error.message;
        } finally {
            button.disabled = false;
            button.textContent = 'Baca Evidence dengan AI';
        }
    });
})();
</script>
</section>
