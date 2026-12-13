@php
    $tabs = ['material' => 'Material', 'defect' => 'Jenis Defect', 'sla' => 'Aturan SLA'];
    $requestedTab = request()->query('tab');
    $tab = is_string($requestedTab) && isset($tabs[$requestedTab]) ? $requestedTab : 'material';
    $term = request()->query('q');
    $search = is_string($term) ? trim($term) : '';
    $rules = config('qic_sla.rules', []);
    $days = [1 => 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
    $ruleLabels = [
        'SLA-01' => 'Verifikasi oleh Quality', 'SLA-02' => 'Penugasan issue', 'SLA-03' => 'Respons awal',
        'SLA-04' => 'Pengiriman 3C', 'SLA-05' => 'Review 3C oleh Quality', 'SLA-06' => 'Revisi 3C',
        'SLA-07' => 'Tindakan korektif', 'SLA-08' => 'Penutupan issue', 'SLA-09' => 'Penyelesaian keseluruhan',
    ];
    $references = $tab === 'sla' ? collect() : $overview->filter(fn ($record) => filled($record->{$tab}))
        ->groupBy($tab)
        ->map(function ($issues, $key) use ($tab) {
            return [
                'label' => (string) $key,
                'name' => $tab === 'material' ? $issues->pluck('material_name')->filter()->unique()->implode(' / ') : '',
                'count' => $issues->count(),
            ];
        })
        ->filter(fn ($row) => mb_stripos($row['label'].' '.$row['name'], $search) !== false)
        ->sortBy('label');
    $lastPage = max(1, (int) ceil($references->count() / 10));
    $pageInput = filter_var(request()->query('ref_page'), FILTER_VALIDATE_INT);
    $page = min($lastPage, max(1, $pageInput ?: 1));
@endphp

<style>
    .qic-master-tabs, .qic-master-search, .qic-master-pages { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
    .qic-master-tabs { margin-bottom: 14px; }
    .qic-master-search { margin: 12px 0; align-items: end; }
    .qic-master-search .qic-field { flex: 1 1 220px; margin: 0; }
    .qic-master-pages { margin-top: 12px; justify-content: space-between; }
    .qic-master-schedule { margin-top: 16px; }
    .qic-master-schedule summary { cursor: pointer; font-weight: 600; }
</style>

<nav class="qic-master-tabs" aria-label="Kategori master data">
    @foreach ($tabs as $key => $label)
        <a class="qic-button qic-small-button{{ $tab === $key ? '' : ' qic-secondary' }}"
            href="{{ route('quality.master-data', ['tab' => $key]) }}"
            @if ($tab === $key) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
</nav>

@if ($tab === 'sla')
    <section class="qic-card">
        <h2>Target SLA per Tahap</h2>
        <p class="qic-small qic-muted">{{ config('qic_sla.version') }} · {{ config('qic_sla.timezone') }}. Jam kerja mengikuti jadwal dan jeda. Waktu kalender berjalan terus.</p>
        <div class="qic-table-scroll" role="region" aria-label="Target SLA" tabindex="0">
            <table data-qic-page-size="5">
                <thead><tr><th scope="col">Kode</th><th scope="col">Tahap</th><th scope="col">Target</th><th scope="col">Dasar hitung</th></tr></thead>
                <tbody>
                    @foreach ($rules as $code => $rule)
                        <tr>
                            <td>{{ $code }}</td><td>{{ $ruleLabels[$code] ?? $rule['name'] }}</td>
                            <td>{{ $rule['target_minutes'] }} menit</td>
                            <td>{{ $rule['clock'] === 'working' ? 'Jam kerja' : 'Waktu kalender' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <details class="qic-master-schedule">
            <summary>Jadwal kerja dan jeda SLA</summary>
            <dl class="qic-details">
                @foreach (config('qic_sla.schedule', []) as $day => $windows)
                    <dt>{{ $days[$day] }}</dt>
                    <dd>{{ collect($windows)->map(fn ($window) => $window[0].'–'.$window[1].($window[1] <= $window[0] ? ' (hari berikutnya)' : ''))->implode(', ') ?: 'Libur' }}</dd>
                @endforeach
                <dt>Jeda</dt><dd>{{ collect(config('qic_sla.breaks', []))->map(fn ($window) => implode('–', $window))->implode(', ') }}</dd>
            </dl>
        </details>
        <div class="qic-actions"><a class="qic-button qic-secondary" href="{{ route('quality.sla-monitoring') }}">Buka Monitoring SLA</a></div>
    </section>
@else
    <section class="qic-card">
        <h2>{{ $tab === 'material' ? 'Referensi Material' : 'Referensi Jenis Defect' }}</h2>
        <p class="qic-small qic-muted">Diambil dari complaint yang dapat diakses Quality, termasuk catatan simulasi. Referensi ini bersifat baca saja.</p>
        <form class="qic-master-search" action="{{ route('quality.master-data') }}" method="GET">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <label class="qic-field">Cari {{ $tab === 'material' ? 'material' : 'defect' }}
                <input name="q" type="search" value="{{ $search }}" placeholder="{{ $tab === 'material' ? 'Kode atau nama material' : 'Nama defect' }}">
            </label>
            <button class="qic-button" type="submit">Cari</button>
            <a class="qic-button qic-secondary" href="{{ route('quality.master-data', ['tab' => $tab]) }}">Reset</a>
        </form>
        @if ($references->isEmpty())
            <p class="qic-muted">Referensi yang sesuai tidak ditemukan.</p>
        @else
            <div class="qic-table-scroll" role="region" aria-label="{{ $tabs[$tab] }}" tabindex="0">
                <table>
                    <thead>
                        <tr><th scope="col">{{ $tab === 'material' ? 'Kode Material' : 'Jenis Defect' }}</th>
                        @if ($tab === 'material')<th scope="col">Nama Material</th>@endif
                        <th scope="col">Jumlah Issue</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($references->forPage($page, 10) as $row)
                            <tr>
                                <td>{{ $row['label'] }}</td>
                                @if ($tab === 'material')<td>{{ $row['name'] ?: '—' }}</td>@endif
                                <td>{{ $row['count'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <nav class="qic-master-pages" aria-label="Halaman referensi">
                <span class="qic-small qic-muted">{{ $references->count() }} referensi · Halaman {{ $page }} dari {{ $lastPage }}</span>
                <div class="qic-inline-actions">
                    @if ($lastPage > 1)
                    @if ($page > 1)<a class="qic-button qic-secondary qic-small-button" href="{{ request()->fullUrlWithQuery(['ref_page' => $page - 1]) }}" aria-label="Halaman sebelumnya">‹</a>
                    @else
                        <button type="button" class="qic-button qic-secondary qic-small-button" aria-label="Halaman sebelumnya" disabled>‹</button>
                    @endif
                    @if ($page < $lastPage)<a class="qic-button qic-secondary qic-small-button" href="{{ request()->fullUrlWithQuery(['ref_page' => $page + 1]) }}" aria-label="Halaman berikutnya">›</a>
                    @else
                        <button type="button" class="qic-button qic-secondary qic-small-button" aria-label="Halaman berikutnya" disabled>›</button>
                    @endif
                    @endif
                </div>
            </nav>
        @endif
    </section>
@endif
