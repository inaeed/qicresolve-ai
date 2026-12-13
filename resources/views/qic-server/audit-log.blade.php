@php
    $isNotification = $isNotification ?? false;
    $activityRoute = $isNotification ? $qicRole.'.notifications' : 'quality.audit-log';
    $actionLabels = [
        'acknowledge' => 'Terima penugasan', 'assign' => 'Tugaskan Auto Line', 'verify' => 'Verifikasi issue',
        'return_info' => 'Minta kelengkapan', 'reject' => 'Tolak issue', 'investigate' => 'Simpan investigasi',
        'submit_3c' => 'Kirim respons 3C', 'approve' => 'Setujui 3C', 'revise' => 'Minta revisi 3C',
        'reject_3c' => 'Tolak 3C', 'corrective' => 'Kirim tindakan korektif', 'close' => 'Tutup issue',
        'return_corrective' => 'Kembalikan tindakan', 'duplicate_reported' => 'Laporkan kejadian serupa',
        'submit' => 'Kirim complaint', 'draft' => 'Simpan draft',
    ];
    $actions = $activity->pluck('action')->unique()->sortBy(fn ($action) => $actionLabels[$action] ?? $action);
    $searchInput = request()->query('audit_search');
    $search = is_string($searchInput) ? trim($searchInput) : '';
    $actionInput = request()->query('audit_action');
    $selectedAction = is_string($actionInput) && $actions->containsStrict($actionInput) ? $actionInput : '';
    $filtered = $activity->filter(function ($event) use ($search, $selectedAction, $actionLabels) {
        if ($selectedAction !== '' && $event->action !== $selectedAction) {
            return false;
        }
        $content = implode(' ', [$event->issue?->code, $event->actor?->name ?? 'Sistem', $event->action, $actionLabels[$event->action] ?? '', $event->note]);

        return $search === '' || mb_stripos($content, $search) !== false;
    });
    $perPage = 10;
    $lastPage = max(1, (int) ceil($filtered->count() / $perPage));
    $requestedPage = filter_var(request()->query('audit_page'), FILTER_VALIDATE_INT);
    $currentPage = min($lastPage, max(1, $requestedPage ?: 1));
    $pageRows = $filtered->forPage($currentPage, $perPage);
@endphp

<style>
    .qic-audit-filters { display: flex; align-items: end; flex-wrap: wrap; gap: 10px; margin: 14px 0; }
    .qic-audit-filters .qic-field { margin: 0; }
    .qic-audit-search { flex: 1 1 220px; }
    .qic-audit-table td, .qic-audit-table th { padding: 9px 10px; }
    .qic-audit-table td:first-child { min-width: 115px; }
    .qic-audit-table details { min-width: 100px; }
    .qic-audit-table summary { cursor: pointer; color: #07576a; }
    .qic-audit-table details p { margin: 7px 0 0; white-space: pre-wrap; }
    .qic-audit-pages { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px; margin-top: 14px; }
</style>

<section class="qic-card" aria-label="{{ $isNotification ? 'Daftar notifikasi issue' : 'Daftar aktivitas issue' }}">
    <p class="qic-small qic-muted">
        {{ $isNotification ? 'Pembaruan status dan laporan kejadian serupa' : 'Aktivitas terbaru di atas' }} · Waktu WIB
    </p>
    <form class="qic-audit-filters" action="{{ route($activityRoute) }}" method="GET">
        <label class="qic-field qic-audit-search">Cari aktivitas
            <input type="search" name="audit_search" placeholder="Kode issue, pelaku, atau catatan" value="{{ $search }}">
        </label>
        <label class="qic-field">Tindakan
            <select name="audit_action">
                <option value="">Semua tindakan</option>
                @foreach ($actions as $action)
                    <option value="{{ $action }}" @selected($selectedAction === $action)>{{ $actionLabels[$action] ?? $action }}</option>
                @endforeach
            </select>
        </label>
        <button class="qic-button" type="submit">Terapkan</button>
        <a class="qic-button qic-secondary" href="{{ route($activityRoute) }}">Reset</a>
    </form>
    @if ($pageRows->isEmpty())
        <p class="qic-muted">{{ $isNotification ? 'Belum ada notifikasi yang sesuai dengan filter.' : 'Belum ada aktivitas yang sesuai dengan filter.' }}</p>
    @else
        <div class="qic-table-scroll" role="region" aria-label="Aktivitas issue" tabindex="0">
            <table class="qic-audit-table">
                <thead><tr><th scope="col">Waktu</th><th scope="col">Issue</th><th scope="col">Tindakan</th><th scope="col">Pelaku</th><th scope="col">Perubahan status</th><th scope="col">Catatan</th></tr></thead>
                <tbody>
                    @foreach ($pageRows as $event)
                        <tr>
                            <td>{{ $event->created_at?->copy()->setTimezone('Asia/Jakarta')->format('d/m/Y H:i') ?? '—' }}</td>
                            <td>
                                @if ($event->issue)
                                    <a href="{{ route($qicRole.'.issues.show', ['issue' => $event->issue->code]) }}">{{ $event->issue->code }}</a>
                                @else
                                    —
                                @endif
                            </td>
                            <td>{{ $actionLabels[$event->action] ?? $event->action }}</td>
                            <td>{{ $event->actor?->name ?? 'Sistem' }}</td>
                            <td>
                                @if ($event->from_status !== $event->to_status)
                                    {{ $statuses[$event->from_status][0] ?? $event->from_status ?? 'Baru' }}
                                    →
                                    {{ $statuses[$event->to_status][0] ?? $event->to_status ?? '—' }}
                                @else
                                    <span class="qic-muted">Tidak berubah</span>
                                @endif
                            </td>
                            <td>
                                @if (filled($event->note))
                                    <details><summary>Lihat catatan</summary><p>{{ $event->note }}</p></details>
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <nav class="qic-audit-pages" aria-label="{{ $isNotification ? 'Halaman notifikasi' : 'Halaman audit log' }}">
            <span class="qic-small qic-muted">Halaman {{ $currentPage }} dari {{ $lastPage }} · {{ $filtered->count() }} {{ $isNotification ? 'notifikasi' : 'aktivitas' }}</span>
            <div class="qic-inline-actions">
                @if ($lastPage > 1)
                @if ($currentPage > 1)
                    <a class="qic-button qic-secondary qic-small-button" href="{{ request()->fullUrlWithQuery(['audit_page' => $currentPage - 1]) }}" aria-label="Halaman sebelumnya">‹</a>
                @else
                    <button type="button" class="qic-button qic-secondary qic-small-button" aria-label="Halaman sebelumnya" disabled>‹</button>
                @endif
                @if ($currentPage < $lastPage)
                    <a class="qic-button qic-secondary qic-small-button" href="{{ request()->fullUrlWithQuery(['audit_page' => $currentPage + 1]) }}" aria-label="Halaman berikutnya">›</a>
                @else
                    <button type="button" class="qic-button qic-secondary qic-small-button" aria-label="Halaman berikutnya" disabled>›</button>
                @endif
                @endif
            </div>
        </nav>
    @endif
</section>
