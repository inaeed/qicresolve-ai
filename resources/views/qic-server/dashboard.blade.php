@php
$roleInfo = [
 'main-assy'=>['Pantau complaint Anda','Laporkan temuan defect, lengkapi bukti, dan ikuti perkembangan penanganan.',['Complaint Saya'=>$overview->count(),'Perlu Dilengkapi'=>$overview->whereIn('status',['draft','need_information'])->count(),'Dalam Proses'=>$overview->whereNotIn('status',['draft','closed','rejected'])->count(),'Selesai'=>$overview->where('status','closed')->count()]],
 'auto-line'=>['Pusat Penanganan Auto Line','Terima penugasan, simpan investigasi dan containment, lalu susun respons 3C.',['Total Penugasan'=>$overview->count(),'Belum Diterima'=>$overview->where('status','assigned')->count(),'Perlu Respons / Revisi'=>$overview->whereIn('status',['investigation','revision_requested','three_c_rejected'])->count(),'Tindakan Korektif'=>$overview->whereIn('status',['approved','corrective'])->count()]],
 'quality'=>['Pusat Kendali Quality','Verifikasi complaint, tentukan pemilik proses, dan tinjau hasil penanganan.',['Total Issue'=>$overview->count(),'Menunggu Verifikasi'=>$overview->where('status','waiting_verification')->count(),'Menunggu Review 3C'=>$overview->where('status','waiting_review')->count(),'SLA Violation'=>collect($slaSummaries)->filter(fn ($summary) => collect($summary['measurements'] ?? [])->whereIn('measurement_state', ['running', 'completed'])->contains('status', 'violation'))->count()]],
][$qicRole];
$qualityStatLinks = $qicRole === 'quality' ? [
    'Total Issue' => route('quality.issues.index'),
    'Menunggu Verifikasi' => route('quality.issues.index', ['status' => 'waiting_verification']),
    'Menunggu Review 3C' => route('quality.reviews.index'),
    'SLA Violation' => route('quality.sla-monitoring', ['sla' => 'violation']),
] : [];
$priorityStatuses = match($qicRole){'main-assy'=>['draft','need_information'],'auto-line'=>['assigned','investigation','revision_requested','three_c_rejected','approved','corrective'],default=>['waiting_verification','verified','waiting_review','waiting_final']};
$metrics = $roleInfo[2];
$mainMetric = array_key_first($metrics);
@endphp
<style>
    .qic-dashboard-surface .qic-role-intro { background: transparent; border: 0; padding: 0; }
    .qic-dashboard-grid {
        display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, .85fr) minmax(0, 1.65fr);
        gap: 14px; align-items: stretch;
    }
    .qic-dashboard-grid > .qic-card { margin: 0; }
    .qic-trend-pair { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 184px), 1fr)); gap: 10px; min-width: 0; }
    .qic-dashboard-surface .qic-trend-pair > .qic-card { margin: 0; padding: 12px; }
    .qic-trend-pair .qic-workflow-chart-track { height: 94px; }
    .qic-trend-pair h2 { font-size: 16px; margin-bottom: 8px; }
    @media (max-width: 1060px) {
        .qic-dashboard-grid > .qic-trend-pair { grid-column: 1 / -1; }
    }
    .qic-dashboard-grid > .qic-card:has(h2[data-quality-priority]) { grid-column: 1 / -1; }
    .qic-dashboard-feature { display: flex; flex-direction: column; gap: 14px; padding: 16px; }
    .qic-dashboard-surface .qic-feature-total {
        padding: 16px; border-radius: 12px; color: white; background: linear-gradient(140deg, #12384b, #087080);
        box-shadow: 0 6px 14px rgb(8 112 128 / 19%);
    }
    .qic-dashboard-surface .qic-stat { margin: 0; padding: 13px 14px; }
    .qic-dashboard-surface .qic-stat p { margin: 0; }
    .qic-dashboard-surface .qic-stat strong { margin-bottom: 0; font-size: 25px; }
    .qic-dashboard-surface .qic-feature-total strong { font-size: 36px; }
    .qic-dashboard-metrics { display: grid; gap: 8px; }
    .qic-dashboard-surface .qic-page-links { margin-bottom: 0; gap: 6px; }
    .qic-dashboard-surface .qic-page-links .qic-button { border-radius: 999px; min-height: 34px; padding: 6px 10px; font-size: 11px; }
    .qic-dashboard-surface .qic-sla-visuals { grid-template-columns: minmax(0, 1fr); gap: 12px; padding: 16px; container-type: inline-size; }
    .qic-quality-trend-pair { grid-template-columns: minmax(0, 1fr); }
    .qic-quality-trend-pair .qic-line-panel svg { max-height: 140px; }
    @container (min-width: 390px) {
        .qic-quality-trend-pair { grid-template-columns: minmax(165px, 2fr) minmax(0, 3fr); }
    }
    .qic-dashboard-surface .qic-sla-composition { border: 0; padding: 0; display: grid; grid-template-columns: auto minmax(0, 1fr); gap: 6px 8px; align-items: center; }
    .qic-dashboard-surface .qic-sla-composition h2 { grid-column: 1 / -1; margin: 0; }
    .qic-dashboard-surface .qic-sla-composition > a { grid-column: 1 / -1; justify-self: start; }
    .qic-dashboard-surface .qic-sla-legend { font-size: 11px; line-height: 1.25; }
    .qic-dashboard-surface .qic-review-legend-row { gap: 5px; min-height: 24px; padding-block: 2px; }
    .qic-dashboard-surface .qic-sla-donut { width: 96px; margin: 0; }
    .qic-dashboard-surface .qic-sla-donut-center { background: var(--qic-panel); }
    .qic-dashboard-surface .qic-sla-donut-center span { font-size: 8px; }
    .qic-dashboard-surface .qic-sla-composition > a { font-size: 11px; }
    .qic-dashboard-lists { margin-top: 16px; }
    @media (max-width: 1060px) {
        .qic-dashboard-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .qic-dashboard-grid > .qic-card:nth-child(n+3) { grid-column: 1 / -1; }
    }
    @media (max-width: 600px) {
        .qic-dashboard-grid { grid-template-columns: minmax(0, 1fr); }
        .qic-dashboard-metrics { grid-template-columns: repeat(auto-fit, minmax(min(100%, 130px), 1fr)); }
    }
</style>
<div class="qic-workspace-surface qic-dashboard-surface">
<div class="qic-role-intro"><h2>{{ $roleInfo[0] }}</h2><p>{{ $roleInfo[1] }}</p></div>
<div class="qic-dashboard-grid">
<section class="qic-card qic-dashboard-feature" aria-label="Ringkasan dan shortcut">
    <div class="qic-feature-total qic-stat qic-on-dark">
        <p>{{ $mainMetric }}</p>
        <strong>
            @if (isset($qualityStatLinks[$mainMetric]))
                <a class="qic-stat-link" aria-label="{{ $mainMetric }}: {{ $metrics[$mainMetric] }}" href="{{ $qualityStatLinks[$mainMetric] }}">{{ $metrics[$mainMetric] }}</a>
            @else
                {{ $metrics[$mainMetric] }}
            @endif
        </strong>
    </div>
<div class="qic-page-links">
@if($qicRole==='main-assy')<a class="qic-button" href="{{ route('main-assy.issues.create') }}">+ Buat Complaint</a><a class="qic-button qic-secondary" href="{{ route('main-assy.tracking') }}">Tracking Issue</a>
@elseif($qicRole==='auto-line')<a class="qic-button" href="{{ route('auto-line.issues.index') }}">Penugasan Saya</a><a class="qic-button qic-secondary" href="{{ route('auto-line.responses.index') }}">Respons 3C</a><a class="qic-button qic-secondary" href="{{ route('auto-line.history') }}">Riwayat Penanganan</a>
@else
    @php
        $latestIssue = $overview->sortByDesc('created_at')->first();
        $countUnread = fn ($shortcut) => $shortcutUpdates->get($shortcut, collect())->count();
    @endphp
    <a class="qic-button" href="{{ route('quality.assignments') }}">
        Penugasan Auto Line
        @include('qic-server.unread-badge', ['count' => $countUnread('assignments')])
    </a>
    @if ($latestIssue)
        <a class="qic-button qic-secondary" href="{{ route('quality.issues.index') }}">
            @include('layouts.qic-icon', ['icon' => 'issues'])
            Issue Terbaru
            @include('qic-server.unread-badge', ['count' => $countUnread('latest')])
        </a>
    @endif
    <a class="qic-button qic-secondary" href="{{ route('quality.reviews.index') }}">
        @include('layouts.qic-icon', ['icon' => 'reviews'])
        Review 3C
        @include('qic-server.unread-badge', ['count' => $countUnread('reviews')])
    </a>
    <a class="qic-button qic-secondary" href="{{ route('quality.reports') }}">
        @include('layouts.qic-icon', ['icon' => 'reports'])
        Laporan
        @include('qic-server.unread-badge', ['count' => $countUnread('reports')])
    </a>
@endif
</div>
</section>
<div class="qic-dashboard-metrics">
    @foreach (array_slice($metrics, 1, null, true) as $label => $total)
        <article class="qic-card qic-stat">
            <p>{{ $label }}</p>
            <strong>
                @if (isset($qualityStatLinks[$label]))
                    <a class="qic-stat-link" aria-label="{{ $label }}: {{ $total }}" href="{{ $qualityStatLinks[$label] }}">{{ $total }}</a>
                @else
                    {{ $total }}
                @endif
            </strong>
        </article>
    @endforeach
</div>
@if ($qicRole === 'quality')
    @include('qic-server.sla-monitoring', ['records' => $overview, 'dashboardOverview' => true])
@else
    <div class="qic-trend-pair">
        @include('qic-server.dashboard-workflow-chart')
        @include('qic-server.dashboard-line-chart')
    </div>
@endif
</div>
@if ($qicRole !== 'quality')
<div class="qic-dashboard-lists">
    @include('qic-server.issue-list', ['records' => $overview->whereIn('status', $priorityStatuses)->take(5), 'listTitle' => 'Prioritas Tindak Lanjut'])
    @include('qic-server.issue-list', ['records' => $overview->take(5), 'listTitle' => 'Issue Terbaru'])
</div>
@endif
</div>
