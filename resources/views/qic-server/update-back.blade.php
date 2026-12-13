@php
    $returnList = match (request()->query('qic_from')) {
        'latest' => ['quality.issues.index', 'Daftar Issue'],
        'assignments' => ['quality.assignments', 'Penugasan Auto Line'],
        'reviews' => ['quality.reviews.index', 'Antrean Review 3C'],
        'reports' => ['quality.reports', 'Daftar Laporan'],
        default => null,
    };
@endphp
@if ($returnList && ($qicRole ?? 'quality') === 'quality')
    <nav aria-label="Kembali ke daftar pembaruan">
        <a class="qic-button qic-secondary qic-small-button" href="{{ route($returnList[0]) }}">← {{ $returnList[1] }}</a>
    </nav>
@endif
