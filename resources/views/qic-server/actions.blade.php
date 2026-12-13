@php
 $actionForms=[];
 if($qicRole==='quality') {
  if($issue->status==='waiting_verification')$actionForms=['verify'=>'Verifikasi','return_info'=>'Minta Kelengkapan','reject'=>'Tolak Issue'];
  if($issue->status==='verified')$actionForms=['assign'=>'Tugaskan Auto Line'];
  if($issue->status==='waiting_review')$actionForms=['approve'=>'Setujui 3C','revise'=>'Minta Revisi 3C','reject_3c'=>'Tolak 3C'];
  if($issue->status==='waiting_final')$actionForms=['close'=>'Verifikasi dan Tutup Issue','return_corrective'=>'Kembalikan Tindakan'];
 }
 if($qicRole==='auto-line') {
  if($issue->status==='assigned')$actionForms=['acknowledge'=>'Terima Penugasan'];
  if(in_array($issue->status,['investigation','revision_requested','three_c_rejected']))$actionForms=['investigate'=>'Simpan Investigasi dan Containment','submit_3c'=>'Kirim Versi 3C Baru'];
  if(in_array($issue->status,['approved','corrective']))$actionForms=['corrective'=>'Kirim Hasil Tindakan'];
 }
 if(str_starts_with($qicPage,'responses.')) $actionForms=array_intersect_key($actionForms,array_flip(['submit_3c']));
 if($qicPage==='corrective') $actionForms=array_intersect_key($actionForms,array_flip(['corrective']));
 if($qicPage==='reviews.show') $actionForms=array_intersect_key($actionForms,array_flip(['approve','revise','reject_3c']));
 if($qicPage==='issues.verify') $actionForms=array_intersect_key($actionForms,array_flip(['verify','return_info','reject']));
 if($qicPage==='final-verification') $actionForms=array_intersect_key($actionForms,array_flip(['close','return_corrective']));
@endphp
@if(
    $qicRole === 'quality'
    && count(array_intersect(
        array_keys($actionForms),
        ['verify', 'return_info', 'reject', 'approve',
         'revise', 'reject_3c', 'close', 'return_corrective']
    )) > 0
)
<section
    class="qic-card"
    id="qic-quality-ai"
    data-url="{{ route('qic.issues.quality-suggestion', ['code' => $issue->code]) }}"
>
    @csrf

    <h2>Quality Decision Assistant</h2>

    <p class="qic-small qic-muted">
        Membantu mengevaluasi data issue dan menyusun catatan.
        Isi foto/PDF belum dianalisis. Periksa evidence secara langsung.
        Keputusan tetap dilakukan oleh Quality.
    </p>

    <button type="button" class="qic-button" data-quality-ai-button>
        Bantu Evaluasi Issue
    </button>

    <p data-quality-ai-status role="status" aria-live="polite"></p>
    <p data-quality-ai-reason style="white-space:pre-wrap"></p>
</section>
@endif
@php
    $qualityInline = $qicRole === 'quality';
    $modalActions = $qualityInline ? [] : array_diff_key($actionForms, ['submit_3c' => true]);
    $savedDecision = $qualityInline ? $issue->audits->first(fn ($audit) =>
        filled($audit->note) && in_array($audit->action, [
            'verify', 'return_info', 'reject', 'approve', 'revise', 'reject_3c',
            'close', 'return_corrective', 'Keputusan kasus sebelumnya dikirim',
        ], true)
    ) : null;
@endphp
<style>
    .qic-app #workspace .qic-compact-action-fields textarea { min-height: 68px; }
    .qic-action-buttons { display: flex; flex-wrap: wrap; gap: 10px; }
    .qic-action-dialog:not([open]) { display: none; }
    .qic-app #workspace .qic-action-dialog {
        box-sizing: border-box;
        width: min(560px, calc(100vw - 32px));
        max-height: calc(100dvh - 32px);
        margin: auto;
        overflow: auto;
    }
    .qic-quality-action-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(min(100%, 175px), 1fr));
        gap: 10px;
    }
    .qic-quality-action {
        display: flex;
        flex-direction: column;
        min-width: 0;
        padding: 12px;
        border: 1px solid #86a9b3;
        border-radius: 8px;
    }
    .qic-quality-action form { display: flex; flex: 1; flex-direction: column; gap: 8px; }
    .qic-quality-action textarea { width: 100%; min-height: 74px; resize: vertical; }
    .qic-quality-action form > button { align-self: flex-start; margin-top: auto; }
    .qic-quality-action.is-recommended { outline: 2px solid #00899b; outline-offset: 2px; }
    .qic-quality-saved-note { white-space: pre-wrap; overflow-wrap: anywhere; }
    .qic-action-dialog::backdrop { background: rgb(12 30 45 / 45%); }
</style>

@if($modalActions)
<section class="qic-card">
    <h2>{{ $qicRole === 'quality' ? 'Keputusan Quality' : 'Tindakan Auto Line' }}</h2>
    <div class="qic-action-buttons">
        @foreach($modalActions as $action => $title)
            <button type="button" class="qic-button{{ $loop->first ? '' : ' qic-secondary' }}"
                data-qic-action-open="qic-action-{{ $action }}" aria-haspopup="dialog">
                {{ $title }}
            </button>
        @endforeach
    </div>
</section>
@endif

@if($qualityInline && ($actionForms || $savedDecision))
<section class="qic-card">
    <h2>Keputusan Quality</h2>
    @if($savedDecision)
        <div class="qic-response-step">
            <strong>Catatan keputusan terakhir</strong>
            <div class="qic-small qic-muted">{{ $savedDecision->actor?->name ?? 'Quality' }} · {{ $savedDecision->created_at->format('d/m/Y H:i') }}</div>
            <p class="qic-quality-saved-note">{{ $savedDecision->note }}</p>
        </div>
    @endif
    @if($actionForms)
        <div class="qic-quality-action-grid">
    @endif
@endif

@foreach($actionForms as $action=>$title)
@if($qualityInline)
<article class="qic-quality-action" data-qic-quality-action>
    <h3>{{ $title }}</h3>
@elseif($action === 'submit_3c')
<section class="qic-card"><h2>{{ $title }}</h2>
@else
<dialog id="qic-action-{{ $action }}" class="qic-modal qic-card qic-action-dialog"
    aria-labelledby="qic-action-title-{{ $action }}"
    @if($errors->any() && old('action') === $action) data-qic-action-reopen @endif>
    <div class="qic-modal-head">
        <h2 id="qic-action-title-{{ $action }}">{{ $title }}</h2>
        <button type="button" class="qic-close" data-qic-action-close aria-label="Tutup">×</button>
    </div>
    @if($errors->any() && old('action') === $action)
        <ul class="qic-error" role="alert">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif
@endif
<form method="POST" action="{{ route('qic.issues.action',['code'=>$issue->code]) }}" enctype="multipart/form-data">
@csrf<input type="hidden" name="workspace" value="{{ $qicRole }}"><input type="hidden" name="action" value="{{ $action }}">
@if($action==='assign')<label class="qic-field">Pilih penanggung jawab<select name="owner_id" required><option value="">Pilih Auto Line</option>@foreach($owners as $owner)<option value="{{ $owner->id }}">{{ $owner->name }}</option>@endforeach</select></label>@endif
@if($action==='investigate')
<div class="qic-compact-action-fields">
@foreach(['investigation'=>'Hasil investigasi','containment'=>'Containment / Pengendalian sementara'] as $field=>$label)<label class="qic-field">{{ $label }}<textarea name="{{ $field }}" required maxlength="5000">{{ old($field,$issue->$field) }}</textarea></label>@endforeach
</div>
@endif
@if($action==='submit_3c')
<div style="padding:16px;border:1px solid #badde1;border-radius:12px;margin-bottom:18px">
    <h3>AI 3C Assistant</h3>

    <p class="qic-small qic-muted">
        Membantu menyusun Concern, Cause, dan Countermeasure dari
        complaint serta investigasi yang sudah disimpan.
        Simpan investigasi terbaru terlebih dahulu.
        Periksa dan koreksi usulan sebelum mengirim 3C.
    </p>

    <button
        type="button"
        class="qic-button"
        data-three-c-ai
        data-url="{{ route('qic.issues.three-c-suggestion', ['code' => $issue->code]) }}"
    >
        Bantu Susun 3C
    </button>

    <p data-three-c-status role="status" aria-live="polite"></p>
</div>
<p class="qic-small qic-muted">Setiap pengiriman membuat versi baru. Versi dan evidence sebelumnya tetap tersimpan.</p>
<div class="qic-compact-action-fields">
@foreach(['concern'=>'Concern','cause'=>'Cause (cantumkan temuan dan referensi bukti)','countermeasure'=>'Countermeasure'] as $field=>$label)<label class="qic-field">{{ $label }}<textarea name="{{ $field }}" required maxlength="5000">{{ old($field) }}</textarea></label>@endforeach
</div>
@endif
@if (in_array($action, ['investigate', 'submit_3c', 'corrective'], true))
<input type="file" name="evidence[]" multiple hidden data-three-c-files @if ($action === 'corrective') data-required-evidence @endif>
<button type="button" class="qic-button qic-secondary qic-small-button" data-three-c-upload>Unggah Bukti</button>
<div class="qic-evidence-grid" data-three-c-attached aria-live="polite"></div>
<p class="qic-error" data-three-c-form-error role="alert" hidden></p>
<dialog class="qic-modal" data-three-c-dialog aria-labelledby="qic-upload-title-{{ $action }}">
    <div class="qic-modal-head">
        <h2 id="qic-upload-title-{{ $action }}">{{ match ($action) { 'investigate' => 'Unggah Bukti Investigasi', 'corrective' => 'Unggah Bukti Tindakan Korektif', default => 'Unggah Bukti 3C' } }}</h2>
        <button type="button" class="qic-close" data-three-c-cancel aria-label="Tutup">×</button>
    </div>
    <label class="qic-field">Pilih berkas
        <input type="file" multiple accept="image/jpeg,image/png,image/webp,application/pdf,.xlsx" data-three-c-picker>
    </label>
    <p class="qic-small qic-muted">Maksimal 10 berkas, masing-masing 5 MiB.</p>
    <div class="qic-evidence-grid" data-three-c-preview></div>
    <p class="qic-error" data-three-c-upload-error role="alert" hidden></p>
    <div class="qic-actions">
        <button type="button" class="qic-button qic-secondary" data-three-c-cancel>Batal</button>
        <button type="button" class="qic-button" data-three-c-attach>Lampirkan Bukti</button>
    </div>
</dialog>
@endif
@if($action==='corrective')
@foreach(['corrective_action'=>'Tindakan yang dilakukan','corrective_result'=>'Hasil pemeriksaan / validasi'] as $field=>$label)<label class="qic-field">{{ $label }}<textarea name="{{ $field }}" required maxlength="5000">{{ old($field,$issue->$field) }}</textarea></label>@endforeach
@endif
@if(in_array($action,['verify','return_info','reject','approve','revise','reject_3c','close','return_corrective']))<label class="qic-field">Catatan / alasan<textarea name="note" maxlength="5000" @required($action!=='verify')>{{ old('action') === $action ? old('note') : '' }}</textarea></label>@endif
@if($qualityInline)
<button class="qic-button{{ $loop->first ? '' : ' qic-secondary' }}" type="submit">{{ $title }}</button>
</form></article>
@elseif($action === 'submit_3c')
<button class="qic-button" type="submit">{{ $title }}</button>
</form></section>
@else
<div class="qic-action-buttons">
    <button class="qic-button" type="submit">{{ $title }}</button>
    <button type="button" class="qic-button qic-secondary" data-qic-action-close>Batal</button>
</div>
</form></dialog>
@endif
@endforeach
@if($qualityInline && ($actionForms || $savedDecision))
    @if($actionForms)
        </div>
    @endif
</section>
@endif
<script>
(() => {
    document.querySelectorAll('[data-qic-action-open]').forEach(trigger => {
        const dialog = document.getElementById(trigger.dataset.qicActionOpen);
        if (!dialog) return;

        trigger.addEventListener('click', () => dialog.showModal());
        dialog.querySelectorAll('[data-qic-action-close]').forEach(button => {
            button.addEventListener('click', () => dialog.close());
        });
        dialog.addEventListener('close', () => trigger.focus());
        if (dialog.hasAttribute('data-qic-action-reopen')) dialog.showModal();
    });
})();
</script>
<script>
(() => {
    document.querySelectorAll('[data-three-c-dialog]').forEach(dialog => {
        const form = dialog.closest('form');
        const picker = dialog.querySelector('[data-three-c-picker]');
        const files = form.querySelector('[data-three-c-files]');
        const preview = dialog.querySelector('[data-three-c-preview]');
        const attached = form.querySelector('[data-three-c-attached]');
        const error = dialog.querySelector('[data-three-c-upload-error]');
        const imageTypes = ['image/jpeg', 'image/png', 'image/webp'];

        function renderFiles(container, selection) {
            container.querySelectorAll('img').forEach(image => URL.revokeObjectURL(image.src));
            container.replaceChildren();
            for (const file of selection) {
                const card = document.createElement('div');
                card.className = 'qic-evidence-card';
                if (imageTypes.includes(file.type)) {
                    const image = document.createElement('img');
                    image.className = 'qic-photo';
                    image.alt = 'Pratinjau ' + file.name;
                    image.src = URL.createObjectURL(file);
                    card.append(image);
                }
                card.append(document.createTextNode(file.name));
                container.append(card);
            }
        }

        const openUpload = form.querySelector('[data-three-c-upload]');
        const formError = form.querySelector('[data-three-c-form-error]');
        form.addEventListener('submit', event => {
            if (!files.hasAttribute('data-required-evidence') || files.files.length) return;
            event.preventDefault();
            formError.textContent = 'Lampirkan bukti hasil tindakan sebelum mengirim.';
            formError.hidden = false;
            openUpload.focus();
        });
        openUpload.addEventListener('click', () => {
            error.hidden = true;
            renderFiles(preview, files.files);
            dialog.showModal();
        });
        picker.addEventListener('change', () => {
            error.hidden = true;
            renderFiles(preview, picker.files.length ? picker.files : files.files);
        });
        dialog.querySelectorAll('[data-three-c-cancel]').forEach(button => {
            button.addEventListener('click', () => dialog.close());
        });
        dialog.addEventListener('close', () => {
            picker.value = '';
            renderFiles(preview, []);
        });
        dialog.querySelector('[data-three-c-attach]').addEventListener('click', () => {
            const selection = [...picker.files];
            if (selection.length > 10 || selection.some(file => file.size > 5 * 1024 * 1024)) {
                error.textContent = 'Pilih maksimal 10 berkas dengan ukuran sampai 5 MiB per berkas.';
                error.hidden = false;
                return;
            }
            if (selection.length) {
                files.files = picker.files;
                formError.hidden = true;
                renderFiles(attached, files.files);
            }
            dialog.close();
        });
    });


    document.querySelectorAll('[data-three-c-ai]').forEach(button => {
        if (button.dataset.bound) return;
        button.dataset.bound = 'true';

        const form = button.closest('form');
        const status = form.querySelector('[data-three-c-status]');
        const names = ['concern', 'cause', 'countermeasure'];
        const edited = new Set();

        names.forEach(name => {
            form.elements.namedItem(name)?.addEventListener('input', () => {
                edited.add(name);
            });
        });

        button.addEventListener('click', async () => {
            const hasEmptyField = names.some(name => {
                const field = form.elements.namedItem(name);
                return field && !field.value.trim() && !edited.has(name);
            });

            if (!hasEmptyField) {
                status.textContent =
                    'Semua kolom sudah diisi atau diedit. '
                    + 'Isianmu tidak ditimpa oleh AI.';
                return;
            }

            button.disabled = true;
            button.textContent = 'Sedang menyusun draf…';
            status.textContent = 'Mohon tunggu.';

            try {
                const response = await fetch(button.dataset.url, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': form.elements.namedItem('_token').value,
                    },
                    body: JSON.stringify({}),
                });

                const result = await response.json();

                if (!response.ok) {
                    throw new Error(
                        result.message || 'Draf AI belum berhasil dibuat.'
                    );
                }

                let filled = 0;

                names.forEach(name => {
                    const field = form.elements.namedItem(name);
                    const value = result.fields?.[name];

                    if (
                        field
                        && !field.value.trim()
                        && !edited.has(name)
                        && typeof value === 'string'
                        && value.trim()
                    ) {
                        field.value = value.trim();
                        field.dispatchEvent(
                            new Event('change', { bubbles: true })
                        );
                        filled++;
                    }
                });

                status.textContent =
                    `${filled} kolom kosong diisi dengan usulan AI. `
                    + 'Periksa dan edit sebelum dikirim. '
                    + (result.fields?.notes || '');
            } catch (error) {
                status.textContent = error instanceof SyntaxError
                    ? 'Respons server tidak valid. Muat ulang halaman dan coba lagi.'
                    : error.message;
            } finally {
                button.disabled = false;
                button.textContent = 'Bantu Susun 3C';
            }
        });
    });
})();
</script>
<script>
(() => {
    const panel = document.getElementById('qic-quality-ai');
    if (!panel || panel.dataset.bound) return;

    panel.dataset.bound = 'true';

    const button = panel.querySelector('[data-quality-ai-button]');
    const status = panel.querySelector('[data-quality-ai-status]');
    const reason = panel.querySelector('[data-quality-ai-reason]');
    const forms = new Map();
    const edited = new Set();

    document.querySelectorAll('input[name="action"]').forEach(input => {
        const form = input.closest('form');
        const workspace = form?.elements.namedItem('workspace');
        const note = form?.elements.namedItem('note');

        if (workspace?.value !== 'quality' || !note) return;

        forms.set(input.value, form);

        note.addEventListener('input', () => {
            edited.add(note);
        });
    });

    button.addEventListener('click', async () => {
        button.disabled = true;
        status.textContent = 'Sedang mengevaluasi issue…';
        reason.textContent = '';

        try {
            const response = await fetch(panel.dataset.url, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN':
                        panel.querySelector('input[name="_token"]').value,
                },
                body: JSON.stringify({}),
            });

            const result = await response.json();

            if (!response.ok) {
                throw new Error(
                    result.message || 'Evaluasi AI belum berhasil.'
                );
            }

            forms.forEach(item => {
                item.closest('[data-qic-quality-action]')?.classList.remove('is-recommended');
            });

            const action = result.recommended_action ?? result.review_action;
            const form = forms.get(action);
            const note = form?.elements.namedItem('note');

            if (!form || !note
                || typeof result.note !== 'string'
                || typeof result.reason !== 'string') {
                throw new Error(
                    'Rekomendasi tidak sesuai form. Muat ulang halaman.'
                );
            }

            const card = form.closest('[data-qic-quality-action]');
            const title = card?.querySelector('h3')?.textContent.trim()
                || action;
            const label = result.review_action ? 'Draf untuk review' : 'Rekomendasi';

            reason.textContent = result.reason;

            // Termasuk melindungi isian yang diedit saat AI masih berjalan.
            if (!note.value.trim() && !edited.has(note)) {
                note.value = result.note;
                note.dispatchEvent(
                    new Event('change', { bubbles: true })
                );

                status.textContent =
                    `${label}: ${title}. Draf catatan sudah diisi. `
                    + 'Periksa dan edit sebelum menekan tombol keputusan.';
            } else {
                status.textContent =
                    `${label}: ${title}. Catatanmu tetap dipertahankan.`;

                reason.textContent +=
                    '\n\nUsulan catatan AI:\n' + result.note;
            }

            if (card) {
                card.classList.add('is-recommended');
                card.scrollIntoView({ block: 'nearest' });
            }
        } catch (error) {
            status.textContent = error instanceof SyntaxError
                ? 'Respons server tidak valid. Muat ulang halaman.'
                : error.message;
        } finally {
            button.disabled = false;
        }
    });
})();
</script>