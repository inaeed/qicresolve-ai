@php
    $isMainAssy = $qicRole === 'main-assy';
    $groups = $isMainAssy
        ? [
            'Perlu Dilengkapi' => ['draft', 'need_information'],
            'Verifikasi & Penugasan' => ['waiting_verification', 'verified', 'assigned'],
            'Dalam Penanganan' => ['investigation', 'waiting_review', 'revision_requested', 'three_c_rejected', 'approved', 'corrective', 'waiting_final'],
            'Selesai / Ditutup' => ['closed', 'rejected'],
        ]
        : [
            'Investigasi / Susun 3C' => ['investigation'],
            'Menunggu Review' => ['waiting_review'],
            'Perlu Revisi' => ['revision_requested', 'three_c_rejected'],
            '3C Disetujui' => ['approved', 'corrective', 'waiting_final'],
        ];
    $counts = array_map(fn ($statuses) => $overview->whereIn('status', $statuses)->count(), $groups);
    $total = array_sum($counts);
    $colors = $isMainAssy
        ? ['#a16207', '#173a57', '#08758a', '#347d64']
        : ['#173a57', '#08758a', '#a16207', '#347d64'];
    $segments = [];
    $offset = 0;
    if ($total) {
        foreach (array_values($counts) as $index => $count) {
            if ($count > 0) {
                $end = $offset + $count;
                $segments[] = $colors[$index].' '.(100 * $offset / $total).'% '.(100 * $end / $total).'%';
                $offset = $end;
            }
        }
    }
@endphp

<style>
    .qic-complaint-composition { display: flex; align-items: center; gap: 24px; flex-wrap: wrap; }
    .qic-complaint-ring { display: grid; place-items: center; width: 132px; aspect-ratio: 1; border-radius: 50%; }
    .qic-complaint-ring > div { display: grid; place-content: center; text-align: center; width: 74%; aspect-ratio: 1; border-radius: 50%; background: white; }
    .qic-complaint-ring strong { font-size: 24px; line-height: 1; }
    .qic-complaint-legend { flex: 1 1 220px; max-width: 340px; list-style: none; margin: 0; padding: 0; }
    .qic-complaint-legend li { display: flex; align-items: center; gap: 8px; padding: 5px 0; font-size: 13px; }
    .qic-complaint-legend strong { margin-inline-start: auto; }
    .qic-complaint-swatch { width: 10px; height: 10px; flex: 0 0 10px; border-radius: 50%; }

    .qic-chart-compact .qic-complaint-composition { display: grid; gap: 6px; justify-items: center; }
    .qic-chart-compact .qic-complaint-ring { width: 76px; }
    .qic-chart-compact .qic-complaint-legend li { padding: 2px 0; font-size: 11px; }
</style>

<section class="qic-card{{ $isMainAssy ? '' : ' qic-chart-compact' }}"
    aria-label="{{ $isMainAssy ? 'Status Complaint Saya' : 'Antrean Respons 3C' }}">
    @if ($isMainAssy)
        <h2>Status Complaint Saya</h2>
        <p class="qic-small qic-muted">Jumlah issue per tahap saat ini.</p>
    @endif
    <div class="qic-complaint-composition">
        <div class="qic-complaint-ring" style="background: {{ $segments ? 'conic-gradient('.implode(', ', $segments).')' : '#e2e8f0' }}">
            <div>
                @if ($isMainAssy)
                    <strong>{{ $total }}</strong><span class="qic-small qic-muted">Total complaint</span>
                @endif
            </div>
        </div>
        <ul class="qic-complaint-legend" aria-label="Jumlah issue per tahap">
            @foreach ($counts as $label => $count)
                <li>
                    <span class="qic-complaint-swatch" style="background: {{ $colors[$loop->index] }}" aria-hidden="true"></span>
                    <span>{{ $label }}</span>
                    <strong @unless ($isMainAssy) class="sr-only" @endunless>{{ $count }}</strong>
                </li>
            @endforeach
        </ul>
    </div>
</section>
