@php
    $dashboardOverview = $dashboardOverview ?? false;

    $duration = static function (int $seconds): string {
        $minutes = intdiv(abs($seconds), 60);
        if ($seconds !== 0 && $minutes === 0) {
            return '< 1 menit';
        }
        $days = intdiv($minutes, 1440);
        if ($days >= 30) {
            $months = intdiv($days, 30);
            $remainingDays = $days % 30;

            return $months.' bulan'.($remainingDays ? ' '.$remainingDays.' hari' : '');
        }
        if ($days > 0) {
            return $days.' hari';
        }

        $hours = intdiv($minutes, 60);
        $remainder = $minutes % 60;

        return $hours ? $hours.' jam'.($remainder ? ' '.$remainder.' menit' : '') : $minutes.' menit';
    };
@endphp

@php
    $slaLabels = [
        'on_track' => 'On Track',
        'at_risk' => 'At Risk',
        'compliant' => 'SLA Compliant',
        'violation' => 'SLA Violation',
    ];

    $stateLabels = [
        'running' => 'Berjalan',
        'completed' => 'Selesai',
        'stopped' => 'Dihentikan',
    ];

    $slaColors = [
        'on_track' => '#075985',
        'at_risk' => '#92400e',
        'compliant' => '#166534',
        'violation' => '#b91c1c',
    ];
@endphp

@php
    $slaBadges = [
        'violation' => ['SLA Violation', 'danger'],
        'at_risk' => ['Mendekati Batas', 'warning'],
        'on_track' => ['Dalam Batas', 'info'],
        'compliant' => ['SLA Compliant', 'success'],
        'unmeasured' => ['Belum Terukur', 'neutral'],
    ];
    $slaFilter = $dashboardOverview ? null : request()->query('sla');
    $slaFilter = is_string($slaFilter) && isset($slaBadges[$slaFilter]) ? $slaFilter : null;
    $today = now('Asia/Jakarta')->startOfDay();
    $firstWeek = $today->copy()->subWeeks(3)->startOfWeek();
    $weeks = [];
    for ($week = 0; $week < 4; $week++) {
        $start = $firstWeek->copy()->addWeeks($week);
        $weeks[$start->format('Y-m-d')] = [
            'label' => $start->format('d/m').'–'.$start->copy()->endOfWeek()->format('d/m'),
            'violation' => 0,
        ];
    }

    $slaByIssue = [];
    foreach ($records as $record) {
        $measurements = collect($slaSummaries[$record->id]['measurements'] ?? []);
        $results = $measurements->whereIn('measurement_state', ['running', 'completed'])->pluck('status');
        $slaByIssue[$record->id] = collect(array_keys($slaBadges))->first(
            fn ($status) => $results->contains($status),
            'unmeasured'
        );

        if (! $dashboardOverview) {
            continue;
        }

        foreach ($measurements->where('measurement_state', 'completed') as $measurement) {
            if (empty($measurement['finished_at']) || $measurement['status'] !== 'violation') {
                continue;
            }
            $week = \Carbon\CarbonImmutable::parse($measurement['finished_at'])
                ->setTimezone('Asia/Jakarta')->startOfWeek()->format('Y-m-d');
            if (isset($weeks[$week])) {
                $weeks[$week]['violation']++;
            }
        }
    }

    $totals = array_count_values($slaByIssue);
    $visibleRecords = $records->filter(fn ($record) => ! $slaFilter || $slaByIssue[$record->id] === $slaFilter);
@endphp

<style>
    .qic-sla-visuals { display: grid; grid-template-columns: minmax(0, 2fr) minmax(0, 1fr); gap: 20px; }
    .qic-sla-composition { border-inline-start: 1px solid #dbe6eb; padding-inline-start: 20px; min-width: 0; }
    .qic-sla-donut { display: grid; place-items: center; width: 128px; aspect-ratio: 1; margin: 0 auto 14px; border-radius: 50%; }
    .qic-sla-donut-center { display: grid; place-content: center; text-align: center; width: 74%; aspect-ratio: 1; border-radius: 50%; background: white; }
    .qic-sla-donut-center strong { font-size: 24px; line-height: 1; color: #12384b; }
    .qic-sla-legend { list-style: none; padding: 0; margin: 0; }
    .qic-review-legend-row { display: flex; align-items: center; gap: 8px; min-height: 32px; padding: 4px 0; border-color: transparent; }
    .qic-sla-legend strong { margin-inline-start: auto; }
    .qic-sla-swatch { width: 10px; height: 10px; flex: 0 0 10px; border-radius: 50%; }
    @media (max-width: 760px) {
        .qic-sla-visuals { grid-template-columns: minmax(0, 1fr); }
        .qic-sla-composition { border-inline-start: 0; border-top: 1px solid #dbe6eb; padding: 16px 0 0; }
    }

    .qic-sla-toolbar { display: flex; align-items: end; flex-wrap: wrap; gap: 10px; margin: 16px 0; }
    .qic-sla-toolbar .qic-field { margin: 0; }
    .qic-sla-toolbar .qic-sla-search { flex: 1 1 210px; }
    .qic-sla-details { scroll-margin-top: 16px; }
    .qic-sla-pagination { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-top: 14px; flex-wrap: wrap; }
</style>

@if ($dashboardOverview)
@php
    $reviewStatuses = [
        'waiting' => ['Menunggu Review', '#075985'],
        'revise' => ['Perlu Revisi', '#a16207'],
        'approve' => ['Disetujui', '#087568'],
        'reject_3c' => ['Ditolak', '#b91c1c'],
    ];
    $reviewCounts = array_fill_keys(array_keys($reviewStatuses), 0);
    foreach ($records as $record) {
        $latestResponse = $record->responses->first();
        if ($latestResponse) {
            $decision = $latestResponse->decision ?? 'waiting';
            if (isset($reviewCounts[$decision])) {
                $reviewCounts[$decision]++;
            }
        }
    }
    $compositionTotal = array_sum($reviewCounts);
    $segments = [];
    $offset = 0;
    foreach ($reviewStatuses as $status => [$label, $color]) {
        if (empty($reviewCounts[$status])) {
            continue;
        }
        $end = $offset + $reviewCounts[$status];
        $segments[] = $color.' '.(100 * $offset / $compositionTotal).'% '.(100 * $end / $compositionTotal).'%';
        $offset = $end;
    }
@endphp
<div class="qic-card qic-sla-visuals">
<div class="qic-trend-pair qic-quality-trend-pair">
<section class="qic-sla-composition">
    <h2>Status Review 3C</h2>
    <div class="qic-sla-donut" style="background: {{ $segments ? 'conic-gradient('.implode(', ', $segments).')' : '#e2e8f0' }}">
        <div class="qic-sla-donut-center">
            <strong>{{ $reviewCounts['waiting'] }}</strong>
            <span class="qic-small qic-muted">Menunggu review</span>
        </div>
    </div>
    @if ($compositionTotal)
        <ul class="qic-sla-legend">
            @foreach ($reviewStatuses as $status => [$label, $color])
                <li class="qic-review-legend-row">
                    <span class="qic-sla-swatch" style="background: {{ $color }}" aria-hidden="true"></span>
                    <span>{{ $label }}</span>
                    <strong>{{ $reviewCounts[$status] }}</strong>
                </li>
            @endforeach
        </ul>
        <a class="qic-button qic-secondary qic-small-button" href="{{ route('quality.reviews.index') }}">Buka Antrean Review</a>
    @else
        <p class="qic-small qic-muted">Belum ada respons 3C yang dikirim.</p>
    @endif
</section>
@include('qic-server.dashboard-line-chart', [
    'qualityTrend' => array_map(fn ($week) => ['label' => $week['label'], 'count' => $week['violation']], $weeks),
])
</div>
</div>

@php
    $activeIssues = $visibleRecords->whereNotIn('status', ['draft', 'closed', 'rejected']);
    $activeSlaByIssue = $activeIssues->mapWithKeys(function ($record) use ($slaSummaries) {
        $measurement = collect($slaSummaries[$record->id]['measurements'] ?? [])
            ->where('measurement_state', 'running')
            ->sortBy(fn ($stage) => $stage['target_minutes'] * 60 - $stage['actual_seconds'])
            ->first();

        return [$record->id => $measurement];
    });
    $priorityIssues = $activeIssues->sortBy(function ($record) use ($activeSlaByIssue, $slaByIssue) {
        $stage = $activeSlaByIssue[$record->id];
        if ($stage) {
            return [0, $stage['target_minutes'] * 60 - $stage['actual_seconds']];
        }

        return [$slaByIssue[$record->id] === 'violation' ? 1 : 2, 0];
    })->take(5);
    $closedIssues = $records->where('status', 'closed')->keyBy('id');
    $recentClosures = $activity
        ->filter(fn ($event) => $event->to_status === 'closed' && $event->from_status !== 'closed' && $closedIssues->has($event->issue_id))
        ->sortByDesc('created_at')->unique('issue_id')->take(3);
@endphp

<section id="quality-latest-issues" class="qic-card" style="grid-column: 1 / -1; scroll-margin-top: 16px">
    <div class="qic-page-heading">
        <h2>Issue Terbaru</h2>
        <a class="qic-button qic-secondary qic-small-button" href="{{ route('quality.issues.index') }}">Semua Issue</a>
    </div>
    @if ($records->isEmpty())
        <p class="qic-small qic-muted">Belum ada issue.</p>
    @else
        <div class="qic-table-scroll" role="region" aria-label="Issue terbaru" tabindex="0">
            <table>
                <thead><tr><th scope="col">Issue</th><th scope="col">Material</th><th scope="col">Status</th><th scope="col">Dibuat (WIB)</th><th scope="col">Aksi</th></tr></thead>
                <tbody>
                    @foreach ($records->sortByDesc('created_at')->take(3) as $newIssue)
                        <tr>
                            <td>{{ $newIssue->code }}</td>
                            <td>{{ $newIssue->material_name ?? $newIssue->material }}</td>
                            <td>{{ $statuses[$newIssue->status][0] ?? $newIssue->status }}</td>
                            <td>{{ $newIssue->created_at?->copy()->setTimezone('Asia/Jakarta')->format('d/m/Y H:i') ?? '—' }}</td>
                            <td>
                                @if ($newIssue->status === 'waiting_verification')
                                    <a href="{{ route('quality.issues.verify', ['issue' => $newIssue->code]) }}">Verifikasi</a>
                                @else
                                    <a href="{{ route('quality.issues.show', ['issue' => $newIssue->code]) }}">Buka detail</a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>

<section class="qic-card">
    <div class="qic-page-heading">
        <div>
            <h2 data-quality-priority>Prioritas Tindak Lanjut</h2>
            <a class="qic-small" href="{{ route('quality.sla-monitoring', ['sla' => 'violation']) }}">
                {{ $totals['violation'] ?? 0 }} issue tercatat melanggar SLA
            </a>
        </div>
        <a class="qic-button qic-secondary" href="{{ route('quality.sla-monitoring') }}">Buka Monitoring SLA</a>
    </div>
    @if ($priorityIssues->isEmpty())
        <p class="qic-small qic-muted">Belum ada issue aktif yang perlu ditindaklanjuti.</p>
    @else
        <div class="qic-table-scroll" role="region" aria-label="Prioritas Tindak Lanjut" tabindex="0">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Issue</th>
                        <th scope="col">Material</th>
                        <th scope="col">Tahap</th>
                        <th scope="col">Status SLA</th>
                        <th scope="col">Sisa / Lewat SLA</th>
                        <th scope="col">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($priorityIssues as $record)
                        @php
                            [$label, $tone] = $slaBadges[$slaByIssue[$record->id]];
                            $activeStage = $activeSlaByIssue[$record->id];
                            $secondsLeft = $activeStage ? (int) ($activeStage['target_minutes'] * 60 - $activeStage['actual_seconds']) : null;
                        @endphp
                        <tr>
                            <td><a href="{{ route('quality.issues.show', ['issue' => $record->code]) }}">{{ $record->code }}</a></td>
                            <td>
                                {{ $record->material_name ?? $record->material }}<br>
                                <span class="qic-small qic-muted">PIC: {{ $record->owner?->name ?? 'Belum ditugaskan' }}</span>
                            </td>
                            <td>{{ $statuses[$record->status][0] ?? $record->status }}</td>
                            <td><span class="qic-badge {{ $tone }}">{{ $label }}</span></td>
                            <td>
                                @if ($activeStage)
                                    <strong class="qic-badge {{ $slaBadges[$activeStage['status']][1] }}">
                                        {{ $secondsLeft < 0 ? 'Lewat' : 'Sisa' }} {{ $duration($secondsLeft) }}
                                    </strong><br>
                                    <span class="qic-small qic-muted">{{ $activeStage['name'] }} · {{ $activeStage['clock'] === 'working' ? 'jam kerja' : 'kalender' }}</span>
                                @elseif ($slaByIssue[$record->id] === 'violation')
                                    <span class="qic-small qic-muted">Pelanggaran sebelumnya</span>
                                @else
                                    <span class="qic-small qic-muted">Belum ada SLA aktif</span>
                                @endif
                            </td>
                            <td>
                                @if ($record->status === 'waiting_verification')
                                    <a href="{{ route('quality.issues.verify', ['issue' => $record->code]) }}">Verifikasi</a>
                                @elseif ($record->status === 'verified')
                                    <a href="{{ route('quality.assignments') }}">Tugaskan</a>
                                @elseif ($record->status === 'waiting_review')
                                    <a href="{{ route('quality.reviews.show', ['issue' => $record->code]) }}">Review 3C</a>
                                @elseif ($record->status === 'waiting_final')
                                    <a href="{{ route('quality.final-verification', ['issue' => $record->code]) }}">Verifikasi Akhir</a>
                                @else
                                    <a href="{{ route('quality.sla-monitoring', ['search' => $record->code, 'sla_issue' => $record->code]) }}#sla-details">Lihat SLA</a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>


<section class="qic-card" style="grid-column: 1 / -1">
    <div class="qic-page-heading">
        <h2>Issue Baru Ditutup</h2>
        <a class="qic-button qic-secondary qic-small-button" href="{{ route('quality.reports') }}">Semua Laporan</a>
    </div>
    @if ($recentClosures->isEmpty())
        <p class="qic-small qic-muted">Belum ada penutupan yang tercatat di audit.</p>
    @else
        <div class="qic-table-scroll" role="region" aria-label="Issue baru ditutup" tabindex="0">
            <table>
                <thead><tr><th scope="col">Issue</th><th scope="col">Material</th><th scope="col">Ditutup (WIB)</th><th scope="col">Laporan</th></tr></thead>
                <tbody>
                    @foreach ($recentClosures as $closure)
                        @php
                            $closedIssue = $closedIssues[$closure->issue_id];
                        @endphp
                        <tr>
                            <td>{{ $closedIssue->code }}</td>
                            <td>{{ $closedIssue->material_name ?? $closedIssue->material }}</td>
                            <td>{{ $closure->created_at?->copy()->setTimezone('Asia/Jakarta')->format('d/m/Y H:i') ?? '—' }}</td>
                            <td><a href="{{ route('quality.reports.show', ['issue' => $closedIssue->code]) }}">Lihat laporan</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>

@else
@php
    $perPage = 5;
    $lastPage = max(1, (int) ceil($visibleRecords->count() / $perPage));
    $requestedPage = filter_var(request()->query('sla_page'), FILTER_VALIDATE_INT);
    $currentPage = min($lastPage, max(1, $requestedPage ?: 1));
    $pageRecords = $visibleRecords->forPage($currentPage, $perPage);
    $selectedRecord = $pageRecords->first(
        fn ($record) => $record->code === request()->query('sla_issue')
    );
@endphp

@include('qic-server.sla-uci-benchmark')

<section class="qic-card">
    <h2>Daftar Issue SLA</h2>
    <p class="qic-small qic-muted">
        {{ $records->count() }} issue ·
        <a href="{{ request()->fullUrlWithQuery(['sla' => 'violation', 'sla_page' => null, 'sla_issue' => null]) }}">{{ $totals['violation'] ?? 0 }} pelanggaran</a>
        · SLA simulasi · WIB
    </p>
    <form class="qic-sla-toolbar" action="{{ route('quality.sla-monitoring') }}" method="GET">
        <label class="qic-field qic-sla-search">Cari issue
            <input type="search" name="search" value="{{ is_string(request()->query('search')) ? request()->query('search') : '' }}" placeholder="Kode, material, atau deskripsi">
        </label>
        <label class="qic-field">Status SLA
            <select name="sla">
                <option value="">Semua status</option>
                @foreach ($slaBadges as $key => [$label, $tone])
                    <option value="{{ $key }}" @selected($slaFilter === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <button class="qic-button" type="submit">Terapkan</button>
        <a class="qic-button qic-secondary" href="{{ route('quality.sla-monitoring') }}">Reset</a>
    </form>
    @if ($pageRecords->isEmpty())
        <p>Belum ada issue yang sesuai dengan filter saat ini.</p>
    @else
        <div class="qic-table-scroll" role="region" aria-label="Daftar Issue SLA" tabindex="0">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Issue</th>
                        <th scope="col">Material</th>
                        <th scope="col">Tahap</th>
                        <th scope="col">Status SLA</th>
                        <th scope="col">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($pageRecords as $record)
                        @php
                            [$label, $tone] = $slaBadges[$slaByIssue[$record->id]];
                        @endphp
                        <tr>
                            <td><a href="{{ route('quality.issues.show', ['issue' => $record->code]) }}">{{ $record->code }}</a></td>
                            <td>{{ $record->material_name ?? $record->material }}</td>
                            <td>{{ $statuses[$record->status][0] ?? $record->status }}</td>
                            <td><span class="qic-badge {{ $tone }}">{{ $label }}</span></td>
                            <td>
                                <a href="{{ request()->fullUrlWithQuery(['sla_page' => $currentPage, 'sla_issue' => $record->code]) }}#sla-details"
                                    aria-label="Lihat SLA {{ $record->code }}">Lihat SLA</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <nav class="qic-sla-pagination" aria-label="Halaman daftar SLA">
            <span class="qic-small qic-muted">Halaman {{ $currentPage }} dari {{ $lastPage }} · {{ $visibleRecords->count() }} issue</span>
            <div class="qic-inline-actions">
                @if ($lastPage > 1)
                @if ($currentPage > 1)
                    <a class="qic-button qic-secondary qic-small-button"
                        href="{{ request()->fullUrlWithQuery(['sla_page' => $currentPage - 1, 'sla_issue' => null]) }}"
                        aria-label="Halaman sebelumnya">‹</a>
                @else
                    <button type="button" class="qic-button qic-secondary qic-small-button" aria-label="Halaman sebelumnya" disabled>‹</button>
                @endif
                @if ($currentPage < $lastPage)
                    <a class="qic-button qic-secondary qic-small-button"
                        href="{{ request()->fullUrlWithQuery(['sla_page' => $currentPage + 1, 'sla_issue' => null]) }}"
                        aria-label="Halaman berikutnya">›</a>
                @else
                    <button type="button" class="qic-button qic-secondary qic-small-button" aria-label="Halaman berikutnya" disabled>›</button>
                @endif
                @endif
            </div>
        </nav>
    @endif
</section>

@if ($selectedRecord)
    @php
        $record = $selectedRecord;
        $summary = $slaSummaries[$record->id] ?? [];
        $measurements = $summary['measurements'] ?? [];
    @endphp

    <section class="qic-card qic-sla-details" id="sla-details">
        <div class="qic-page-heading">
            <h2>Pengukuran SLA · {{ $record->code }}</h2>
            <a class="qic-button qic-secondary qic-small-button"
                href="{{ request()->fullUrlWithQuery(['sla_issue' => null]) }}">Tutup rincian</a>
        </div>
        <p>
            <a href="{{ route('quality.issues.show', ['issue' => $record->code]) }}">
                {{ $record->code }}
            </a>
        </p>

        <p>{{ $record->material_name ?? $record->material }}</p>

        <p class="qic-small qic-muted">
            Status issue:
            {{ $statuses[$record->status][0] ?? $record->status }}
            · Pemilik proses:
            {{ $record->owner?->name ?? 'Belum ditugaskan' }}
        </p>

        @if($measurements)
            <div
                style="overflow-x:auto"
                role="region"
                aria-label="Pengukuran SLA {{ $record->code }}"
                tabindex="0"
            >
                <table data-qic-page-size="5" style="width:100%;border-collapse:collapse;min-width:760px">
                    <thead>
                        <tr>
                            @foreach([
                                'Tahap',
                                'Siklus',
                                'Mulai / Selesai WIB',
                                'Target',
                                'Aktual',
                                'Status'
                            ] as $heading)
                                <th style="text-align:left;padding:12px;border-bottom:1px solid #dbe6eb">
                                    {{ $heading }}
                                </th>
                            @endforeach
                        </tr>
                    </thead>

                    <tbody>
                        @foreach($measurements as $row)
                            <tr>
                                <td style="padding:12px;border-bottom:1px solid #dbe6eb">
                                    <strong>{{ $row['rule_id'] }}</strong><br>
                                    {{ $row['name'] }}<br>
                                    <small>
                                        {{ $row['clock'] === 'working'
                                            ? 'Jam kerja'
                                            : 'Waktu kalender' }}
                                    </small>
                                </td>

                                <td style="padding:12px;border-bottom:1px solid #dbe6eb">
                                    {{ $row['cycle'] }}
                                </td>

                                <td style="padding:12px;border-bottom:1px solid #dbe6eb">
                                    {{ \Carbon\CarbonImmutable::parse($row['started_at'])
                                        ->setTimezone('Asia/Jakarta')
                                        ->format('d/m/Y H:i') }}
                                    <br>

                                    @if($row['finished_at'])
                                        {{ \Carbon\CarbonImmutable::parse($row['finished_at'])
                                            ->setTimezone('Asia/Jakarta')
                                            ->format('d/m/Y H:i') }}
                                    @elseif(!empty($row['stopped_at']))
                                        Dihentikan:
                                        {{ \Carbon\CarbonImmutable::parse($row['stopped_at'])
                                            ->setTimezone('Asia/Jakarta')
                                            ->format('d/m/Y H:i') }}
                                    @else
                                        Masih berjalan
                                    @endif
                                </td>

                                <td style="padding:12px;border-bottom:1px solid #dbe6eb">
                                    {{ $duration((int) $row['target_minutes'] * 60) }}
                                </td>

                                <td style="padding:12px;border-bottom:1px solid #dbe6eb">
                                    {{ $duration((int) $row['actual_seconds']) }}

                                    @if($row['overdue_minutes'] > 0)
                                        <br>
                                        <small style="color:#b91c1c">
                                            Lewat
                                            {{ $duration((int) $row['actual_seconds'] - (int) $row['target_minutes'] * 60) }}
                                        </small>
                                    @endif
                                </td>

                                <td style="padding:12px;border-bottom:1px solid #dbe6eb">
                                    <strong style="color:{{ $slaColors[$row['status']] ?? '#475569' }}">
                                        {{ $slaLabels[$row['status']] ?? $row['status'] }}
                                    </strong>
                                    <br>
                                    <small>
                                        {{ $stateLabels[$row['measurement_state']]
                                            ?? $row['measurement_state'] }}
                                    </small>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p>Belum ada pengukuran SLA yang dapat ditampilkan.</p>
        @endif

        @foreach($summary['warnings'] ?? [] as $warning)
            <p class="qic-warning">{{ $warning }}</p>
        @endforeach
    </section>
@endif
@endif
