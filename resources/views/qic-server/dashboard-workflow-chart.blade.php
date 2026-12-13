@php
    $isMainAssy = $qicRole === 'main-assy';
    $groups = $isMainAssy
        ? [
            'Perlu dilengkapi' => ['draft', 'need_information'],
            'Verifikasi / penugasan' => ['waiting_verification', 'verified', 'assigned'],
            'Dalam penanganan' => ['investigation', 'waiting_review', 'revision_requested', 'three_c_rejected', 'approved', 'corrective', 'waiting_final'],
            'Ditutup' => ['closed', 'rejected'],
        ]
        : [
            'Investigasi / susun 3C' => ['investigation'],
            'Menunggu review' => ['waiting_review'],
            'Perlu revisi' => ['revision_requested', 'three_c_rejected'],
            '3C disetujui' => ['approved', 'corrective', 'waiting_final'],
        ];
    $counts = array_map(fn ($group) => $overview->whereIn('status', $group)->count(), $groups);
    $scale = max(1, max($counts));
@endphp

<style>
    .qic-workflow-chart-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 8px; }
    .qic-workflow-chart-item { text-align: center; min-width: 0; }
    .qic-workflow-chart-track {
        height: 130px; padding-top: 24px; display: flex; justify-content: center; align-items: end;
        border-bottom: 1px solid #cedfd9; border-radius: 8px;
        background: repeating-linear-gradient(to top, transparent 0 calc(25% - 1px), #e1e9e6 calc(25% - 1px) 25%);
    }
    .qic-workflow-chart-column {
        position: relative; width: min(36px, 60%); height: var(--column-height); border-radius: 999px;
        background: linear-gradient(90deg, #12384b, #188591);
    }
    .qic-workflow-chart-column strong { position: absolute; left: 50%; bottom: calc(100% + 3px); transform: translateX(-50%); font-size: 13px; }
    .qic-workflow-chart-label { display: block; margin-top: 7px; overflow-wrap: anywhere; }
</style>

<section class="qic-card">
    <h2>{{ $isMainAssy ? 'Status Complaint Saya' : 'Antrean Respons 3C' }}</h2>
    <div class="qic-workflow-chart-grid">
        @foreach ($counts as $label => $count)
            <div class="qic-workflow-chart-item">
                <div class="qic-workflow-chart-track" aria-hidden="true">
                    <div class="qic-workflow-chart-column" style="--column-height: {{ 100 * $count / $scale }}%">
                        <strong>{{ $count }}</strong>
                    </div>
                </div>
                <span class="qic-small qic-workflow-chart-label">{{ $label }}<span class="sr-only">, {{ $count }} issue</span></span>
            </div>
        @endforeach
    </div>
</section>
