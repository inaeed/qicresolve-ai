<style>.qic-unread-review { border-inline-start: 3px solid #26949a !important; }</style>
<div class="qic-menu-grid">@forelse($records as $row)
    @php($rowUpdateCount = $listUpdates->get($row->id, collect())->count())
    <article @class(['qic-card', 'qic-unread-review' => $rowUpdateCount > 0])><span class="qic-badge {{ $statuses[$row->status][1] }}">{{ $statuses[$row->status][0] }}</span><h3>{{ $row->code }} · {{ $row->material }} @include('qic-server.row-update')</h3><p>Auto Line: {{ $row->owner?->name ?? 'Belum ditugaskan' }}</p><p>Versi terbaru: {{ $row->responses->first()?->version ?? '—' }}</p><a class="qic-button" href="{{ $rowUpdateCount ? request()->fullUrlWithQuery(['qic_read' => $row->code]) : route('quality.reviews.show', ['issue' => $row->code]) }}">Tinjau Respons dan Evidence</a></article>
@empty<p class="qic-card">Tidak ada respons 3C yang menunggu review.</p>@endforelse</div>
