@php
    $perPage = 5;
    $lastPage = max(1, (int) ceil($records->count() / $perPage));
    $requestedPage = filter_var(request()->query('tracking_page'), FILTER_VALIDATE_INT);
    $currentPage = min($lastPage, max(1, $requestedPage ?: 1));
@endphp
<style>
    .qic-tracking .qic-role-intro, .qic-tracking .qic-stage { background: #fff; }
    .qic-tracking .qic-role-intro { padding: 14px 16px; margin-bottom: 12px; }
    .qic-tracking .qic-role-intro p, .qic-tracking .qic-stage p { margin-bottom: 6px; }
    .qic-tracking .qic-stage { padding: 12px 14px; }
    .qic-tracking .qic-stage-track { margin: 8px 0; }
</style>
<div class="qic-tracking">
<div class="qic-role-intro"><h2>Perjalanan Complaint</h2><p>Garis menunjukkan tahap penanganan complaint.</p><p class="qic-small qic-muted">Pelaporan → Verifikasi / Penugasan → Investigasi / 3C → Tindakan → Selesai</p></div>
<div class="qic-stage-list">
@forelse($records->forPage($currentPage, $perPage) as $row)
@php
$stage=match($row->status){'draft'=>0,'waiting_verification','need_information','rejected'=>1,'verified','assigned'=>2,'investigation','waiting_review','revision_requested','three_c_rejected'=>3,'approved','corrective','waiting_final'=>4,'closed'=>5,default=>0};
@endphp
<article class="qic-stage"><header><strong>{{ $row->code }} · {{ $row->material }}</strong><span class="qic-badge {{ $statuses[$row->status][1] }}">{{ $statuses[$row->status][0] }}</span></header><div class="qic-stage-track" aria-hidden="true">@for($i=1;$i<=5;$i++)<span class="{{ $i<=$stage?'is-done':'' }}"></span>@endfor</div><p class="qic-small">{{ $row->defect }} · Pemilik proses: {{ $row->owner?->name ?? 'Belum ditugaskan' }}</p><a href="{{ route($qicRole.'.issues.show',['issue'=>$row->code]) }}">Lihat evidence dan riwayat →</a></article>
@empty<p class="qic-card">Belum ada complaint untuk dilacak.</p>@endforelse
</div>
@if ($records->isNotEmpty())
    <nav class="qic-issue-pages" aria-label="Halaman Tracking Issue">
        <span class="qic-small qic-muted">Halaman {{ $currentPage }} dari {{ $lastPage }} · {{ $records->count() }} issue</span>
        <div class="qic-inline-actions">
            @if ($lastPage > 1)
            @if ($currentPage > 1)
                <a class="qic-button qic-secondary qic-small-button" href="{{ request()->fullUrlWithQuery(['tracking_page' => $currentPage - 1]) }}" aria-label="Halaman sebelumnya">‹</a>
            @else
                <button type="button" class="qic-button qic-secondary qic-small-button" aria-label="Halaman sebelumnya" disabled>‹</button>
            @endif
            @if ($currentPage < $lastPage)
                <a class="qic-button qic-secondary qic-small-button" href="{{ request()->fullUrlWithQuery(['tracking_page' => $currentPage + 1]) }}" aria-label="Halaman berikutnya">›</a>
            @else
                <button type="button" class="qic-button qic-secondary qic-small-button" aria-label="Halaman berikutnya" disabled>›</button>
            @endif
            @endif
        </div>
    </nav>
@endif
</div>
