<style>
    .qic-complaint-context { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; margin: 10px 0 0; }
    .qic-complaint-context div { border: 1px solid #dce8eb; border-radius: 8px; padding: 8px 10px; }
    .qic-complaint-context dt { color: #475569; font-size: 12px; }
    .qic-complaint-context dd { margin: 3px 0 0; font-weight: 600; overflow-wrap: anywhere; }
    .qic-outcome-steps .qic-response-step:nth-child(2) { background: #eff8f3; border-color: #347d64; }
    @media (max-width: 450px) {
        .qic-complaint-context { grid-template-columns: minmax(0, 1fr); }
    }

    .qic-response-header { display: flex; align-items: start; justify-content: space-between; flex-wrap: wrap; gap: 8px; }
    .qic-response-header h2 { margin-bottom: 6px; }
    .qic-response-steps { display: grid; gap: 8px; margin: 0; }
    .qic-response-step { padding: 12px 14px; border-inline-start: 3px solid #08758a; border-radius: 8px; background: #f1f8f8; }
    .qic-response-step:nth-child(2) { border-color: #a16207; background: #fffbef; }
    .qic-response-step:nth-child(3) { border-color: #347d64; background: #eff8f3; }
    .qic-response-step dt { font-weight: 700; }
    .qic-response-step dd { margin: 5px 0 0; white-space: pre-wrap; overflow-wrap: anywhere; }

    .qic-progress-steps { counter-reset: qic-step; display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 8px; list-style: none; margin: 12px 0 0; padding: 0; }
    .qic-progress-steps li { counter-increment: qic-step; border-top: 3px solid #dbe6eb; padding: 8px 2px 0; font-size: 12px; }
    .qic-progress-steps li::before { content: counter(qic-step); display: inline-grid; place-items: center; width: 21px; height: 21px; margin-inline-end: 4px; border-radius: 50%; background: #edf3f5; }
    .qic-progress-steps .is-past { border-color: #58a6a5; }
    .qic-progress-steps [aria-current="step"] { border-color: #08758a; color: #0d5364; font-weight: 700; }
    .qic-progress-steps [aria-current="step"]::before { background: #08758a; color: white; }
    .qic-progress-steps .is-stopped { border-color: #b91c1c; color: #991b1b; }
    .qic-progress-steps .is-stopped::before { background: #b91c1c; }
    @media (max-width: 720px) {
        .qic-progress-steps { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }


    .qic-app #workspace .qic-issue-actions a.qic-button {
        min-height: 36px;
        padding: 7px 12px;
    }

    .qic-app #workspace .qic-issue-actions a[aria-current="page"] {
        background: linear-gradient(110deg, #12384b, #08758a);
        border-color: #08758a;
        color: white !important;
    }

    .qic-app #workspace .qic-issue-actions a:not([aria-current]) {
        background: #fff;
        border-color: #bfd5dc;
    }

    .qic-app #workspace .qic-issue-actions a:not([aria-current]):hover {
        background: #edf8f8;
    }


    .qic-issue-grid { display: grid; grid-template-columns: minmax(0, 2fr) minmax(240px, 1fr); gap: 18px; align-items: start; }
    .qic-issue-panel, .qic-issue-side { min-width: 0; }
    .qic-issue-panel > .qic-card, .qic-issue-side > .qic-card { margin-bottom: 16px; }
    .qic-app .qic-issue-summary { padding: 0; overflow: hidden; }
    .qic-issue-summary .qic-summary-head { display: block; padding: 15px 16px; background: linear-gradient(120deg, #12384b, #087080); color: white; }
    .qic-issue-summary .qic-summary-head h2 { margin: 0; overflow-wrap: anywhere; }
    .qic-issue-summary .qic-status-row { margin-bottom: 8px; }
    .qic-issue-summary .qic-summary-facts { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; margin: 0; padding: 12px; }
    .qic-summary-facts > div { min-width: 0; padding: 8px; border: 1px solid #dce8eb; border-radius: 8px; background: #f6fafb; }
    .qic-summary-facts > div:last-child { grid-column: 1 / -1; }
    .qic-summary-facts dt { font-size: 11px; color: #475569; }
    .qic-summary-facts dd { margin: 4px 0 0; font-size: 13px; font-weight: 600; overflow-wrap: anywhere; }
    .qic-summary-facts .qic-summary-reject { background: #e8f5f6; }
    .qic-summary-reject dd { font-size: 17px; color: #0b5364; }
    @media (max-width: 880px) {
        .qic-issue-grid { grid-template-columns: minmax(0, 1fr); }
        .qic-issue-side { display: contents; }
        .qic-issue-summary { grid-row: 1; }
    }

    .qic-ai-result {
        line-height: 1.8;
        overflow-wrap: anywhere;
    }

    .qic-ai-result h1,
    .qic-ai-result h2,
    .qic-ai-result h3 {
        margin: 24px 0 12px;
        font-size: 18px;
        font-weight: 700;
        color: #125166;
    }

    .qic-ai-result p {
        margin: 0 0 12px;
    }

    .qic-ai-result ul,
    .qic-ai-result ol {
        margin: 12px 0;
        padding-left: 24px;
    }

    .qic-ai-result ul { list-style: disc; }
    .qic-ai-result ol { list-style: decimal; }
    .qic-ai-result li { margin-bottom: 8px; }

    .qic-updated-section:target {
        scroll-margin-top: 24px;
        outline: 2px solid #369da3;
        outline-offset: 4px;
    }
    .qic-updated-label { display: none; }
    .qic-updated-section:target > .qic-updated-label { display: inline-flex; margin-bottom: 10px; }

    .qic-ai-result hr {
        margin: 24px 0;
        border: 0;
        border-top: 1px solid #dbe6eb;
    }
</style>
<nav class="qic-detail-tabs qic-issue-actions" aria-label="Bagian penanganan issue">
<a class="qic-button qic-secondary" href="{{ route($qicRole.'.issues.show',['issue'=>$issue->code]) }}" @if($qicPage==='issues.show') aria-current="page" @endif>Detail dan Investigasi</a>
@if($qicRole==='auto-line')<a class="qic-button qic-secondary" href="{{ route('auto-line.responses.create',['issue'=>$issue->code]) }}" @if(str_starts_with($qicPage,'responses.')) aria-current="page" @endif>Respons 3C</a><a class="qic-button qic-secondary" href="{{ route('auto-line.corrective',['issue'=>$issue->code]) }}" @if($qicPage==='corrective') aria-current="page" @endif>Tindakan Korektif</a>@endif
@if($qicRole==='quality')<a class="qic-button qic-secondary" href="{{ route('quality.issues.verify',['issue'=>$issue->code]) }}" @if($qicPage==='issues.verify') aria-current="page" @endif>Verifikasi</a><a class="qic-button qic-secondary" href="{{ route('quality.reviews.show',['issue'=>$issue->code]) }}" @if($qicPage==='reviews.show') aria-current="page" @endif>Review 3C</a><a class="qic-button qic-secondary" href="{{ route('quality.final-verification',['issue'=>$issue->code]) }}" @if($qicPage==='final-verification') aria-current="page" @endif>Verifikasi Akhir</a>@endif
</nav>
@php
    [$label, $tone] = $statuses[$issue->status];
    $processStages = ['Pelaporan', 'Verifikasi / Penugasan', 'Investigasi / Susun 3C', 'Review 3C', 'Tindakan / Verifikasi Akhir', 'Penutupan'];
    $activeStage = match ($issue->status) {
        'draft' => 0,
        'waiting_verification', 'need_information', 'verified', 'assigned', 'rejected' => 1,
        'investigation', 'revision_requested', 'three_c_rejected' => 2,
        'waiting_review' => 3,
        'approved', 'corrective', 'waiting_final' => 4,
        'closed' => 5,
        default => null,
    };

@endphp

@if ($activeStage !== null)
    <section class="qic-card qic-updated-section" id="qic-updated-progress" aria-labelledby="qic-process-title">
        <span class="qic-badge info qic-updated-label">Status diperbarui</span>
        <div class="qic-status-row">
            <strong id="qic-process-title">Progres Penanganan</strong>
            <span class="qic-badge {{ $tone }}">{{ $label }}</span>
        </div>
        <ol class="qic-progress-steps">
            @foreach ($processStages as $index => $stageLabel)
                <li @if ($index === $activeStage) aria-current="step" @endif
                    @class(['is-past' => $index < $activeStage, 'is-stopped' => $index === $activeStage && $issue->status === 'rejected'])>
                    {{ $stageLabel }}
                </li>
            @endforeach
        </ol>
    </section>
@endif

<div class="qic-issue-grid">
<div class="qic-issue-panel">
<section class="qic-card qic-updated-section" id="qic-updated-complaint">
    <span class="qic-badge info qic-updated-label">Complaint diperbarui</span>
    <h2>Deskripsi Complaint</h2>
    <dl class="qic-response-steps">
        <div class="qic-response-step"><dt>Temuan</dt><dd>{{ $issue->description }}</dd></div>
    </dl>
    <dl class="qic-complaint-context">
        <div><dt>Pelapor</dt><dd>{{ $issue->reporter?->name ?? '—' }}</dd></div>
        <div><dt>Kejadian</dt><dd>{{ $issue->occurred_at?->format('d/m/Y H:i') ?? '—' }}</dd></div>
    </dl>
    @if ($issue->source_note)
        <p class="qic-warning" style="margin-top:16px">{{ $issue->source_note }}</p>
    @endif
    @if ($qicRole === 'main-assy' && in_array($issue->status, ['draft', 'need_information'], true))
        <div class="qic-actions"><a class="qic-button" href="{{ route('main-assy.issues.edit', ['issue' => $issue->code]) }}">Lengkapi Complaint</a></div>
    @endif
</section>
@include('qic-server.actions')
@include('qic-server.evidence',['attachments'=>$issue->evidence->whereNull('response_id')->whereIn('category',['defect','label','source_label','reference']),'evidenceTitle'=>'Foto Defect dan Label Material'])
@if (! $issue->investigation && ! $issue->corrective_action && ! $issue->evidence->where('category', 'investigation')->count())
    <section class="qic-card"><p>Belum ada catatan investigasi atau tindakan.</p></section>
@endif
@if ($issue->investigation)
    <section class="qic-card qic-updated-section" id="qic-updated-investigation">
    <span class="qic-badge info qic-updated-label">Investigasi diperbarui</span>
    <h2>Investigasi dan Containment</h2>
        <dl class="qic-response-steps">
            <div class="qic-response-step"><dt>Hasil Investigasi</dt><dd>{{ $issue->investigation }}</dd></div>
            <div class="qic-response-step"><dt>Containment · Pengendalian Sementara</dt><dd>{{ $issue->containment ?: '—' }}</dd></div>
        </dl>
    </section>
@endif
@if($issue->evidence->where('category','investigation')->count())@include('qic-server.evidence',['attachments'=>$issue->evidence->where('category','investigation'),'evidenceTitle'=>'Evidence Investigasi'])@endif
@if ($issue->corrective_action)
    <section class="qic-card qic-updated-section" id="qic-updated-corrective">
    <span class="qic-badge info qic-updated-label">Tindakan diperbarui</span>
    <h2>Hasil Tindakan Korektif</h2>
        <dl class="qic-response-steps qic-outcome-steps">
            <div class="qic-response-step"><dt>Tindakan yang Dilakukan</dt><dd>{{ $issue->corrective_action }}</dd></div>
            <div class="qic-response-step"><dt>Hasil Pemeriksaan</dt><dd>{{ $issue->corrective_result ?: '—' }}</dd></div>
        </dl>
    </section>
    @include('qic-server.evidence', ['attachments' => $issue->evidence->where('category', 'corrective'), 'evidenceTitle' => 'Evidence Tindakan Korektif'])
@endif
@if ($qicRole === 'quality')
<section class="qic-card" id="qic-ai-panel">
    <h2>AI Assistant</h2>

    <p class="qic-small qic-muted">
        Analisis berdasarkan data teks complaint dan investigasi.
        Foto belum dianalisis. Hasil perlu diverifikasi;
        keputusan akhir tetap pada tim Quality.
    </p>

    @if(session('qic_ai_success'))
        <p role="status">{{ session('qic_ai_success') }}</p>
    @endif

    @if(session('qic_ai_error'))
        <p class="qic-warning" role="alert">
            {{ session('qic_ai_error') }}
        </p>
    @endif

    @unless(in_array($issue->status, ['draft', 'rejected', 'closed'], true))
        <form
            method="POST"
            action="{{ route('qic.issues.ai-analysis', ['code' => $issue->code]) }}"
            id="qic-ai-form"
        >
            @csrf
            <input type="hidden" name="workspace" value="{{ $qicRole }}">

            <button type="submit" class="qic-button" id="qic-ai-button">
                {{ $issue->ai_analysis ? 'Analisis Ulang dengan AI' : 'Analisis dengan AI' }}
            </button>

            <p id="qic-ai-loading" role="status" hidden>
                Sedang menganalisis, mohon tunggu…
            </p>
        </form>
    @endunless

    @if($issue->ai_analysis)
        <p class="qic-small qic-muted" style="margin-top:20px">
            Analisis terakhir:
            {{ $issue->ai_analyzed_at?->format('d/m/Y H:i') }}.
            Analisis ulang jika data issue berubah.
        </p>

<div class="qic-ai-result">
    {!! \Illuminate\Support\Str::markdown($issue->ai_analysis, [
        'html_input' => 'strip',
        'allow_unsafe_links' => false,
    ]) !!}
</div>    @else
        <p class="qic-muted">Belum ada hasil analisis AI.</p>
    @endif
</section>

<script>
    (() => {
        const form = document.getElementById('qic-ai-form');

        if (!form || form.dataset.aiBound) return;

        form.dataset.aiBound = 'true';

        form.addEventListener('submit', () => {
            const button = document.getElementById('qic-ai-button');

            button.disabled = true;
            button.textContent = 'Sedang menganalisis…';

            document.getElementById('qic-ai-loading').hidden = false;
        });
    })();
</script>
@endif
@if ($issue->responses->isEmpty())
    <section class="qic-card"><p>Belum ada respons 3C.</p></section>
@endif
@foreach($issue->responses as $response)
<section class="qic-card qic-updated-section" @if($loop->first) id="qic-updated-response" @endif>
    <span class="qic-badge info qic-updated-label">Respons 3C diperbarui</span>
    @php
        $decisionLabels = ['approve' => ['Disetujui', 'success'], 'revise' => ['Perlu revisi', 'warning'], 'reject_3c' => ['Ditolak', 'danger']];
        [$decisionLabel, $decisionTone] = $decisionLabels[$response->decision] ?? ['Menunggu review', 'info'];
    @endphp
    <header class="qic-response-header">
        <div>
            <h2>Respons 3C · Versi {{ $response->version }}</h2>
            <p class="qic-small qic-muted">{{ $response->author?->name ?? '—' }} · {{ $response->created_at->format('d/m/Y H:i') }}</p>
        </div>
        <span class="qic-badge {{ $decisionTone }}">{{ $decisionLabel }}</span>
    </header>
    <dl class="qic-response-steps">
        @foreach (['concern' => 'Concern · Temuan', 'cause' => 'Cause · Penyebab', 'countermeasure' => 'Countermeasure · Tindakan'] as $key => $title)
            <div class="qic-response-step"><dt>{{ $title }}</dt><dd>{{ $response->$key }}</dd></div>
        @endforeach
    </dl>
    @if (filled($response->review_note))
        <p class="qic-review-note"><strong>Catatan Quality</strong>{{ $response->review_note }}</p>
    @endif
</section>
@include('qic-server.evidence',['attachments'=>$response->evidence,'evidenceTitle'=>'Dokumen 3C · Versi '.$response->version])
@endforeach
</div>
<aside class="qic-issue-side" aria-label="Ringkasan dan riwayat issue">
<section class="qic-card qic-issue-summary" aria-label="Identitas issue">
    <header class="qic-summary-head qic-on-dark">
        <div class="qic-status-row">
            <strong>{{ $issue->code }}</strong>
            <span class="qic-badge {{ $tone }}">{{ $label }}</span>
        </div>
        <h2>{{ $issue->material_name ?? $issue->material }}</h2>
    </header>
    <dl class="qic-summary-facts">
        <div><dt>Kode material</dt><dd>{{ $issue->material }}</dd></div>
        <div><dt>Batch / Lot</dt><dd>{{ $issue->batch ?? '—' }}</dd></div>
        <div><dt>Jenis defect</dt><dd>{{ $issue->defect }}</dd></div>
        <div class="qic-summary-reject"><dt>Jumlah reject</dt><dd>{{ $issue->quantity }} pcs</dd></div>
        <div><dt>Pemilik proses</dt><dd>{{ $issue->owner?->name ?? 'Belum ditugaskan' }}</dd></div>
    </dl>
</section>
<section class="qic-card"><h2>Riwayat Issue</h2><ol class="qic-timeline">@foreach($issue->audits as $audit)<li><strong>{{ $audit->action }}</strong><p>{{ $audit->actor?->name ?? 'Sistem' }} · {{ $audit->created_at->format('d/m/Y H:i') }}</p><p>{{ $audit->note }}</p><span class="qic-small">{{ $statuses[$audit->to_status][0] ?? $audit->to_status }}</span></li>@endforeach</ol></section>
</aside>
</div>
