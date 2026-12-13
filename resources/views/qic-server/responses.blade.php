@php
    $editableStatuses = ['investigation', 'revision_requested', 'three_c_rejected'];
    $filterStatuses = ['investigation', 'revision_requested', 'three_c_rejected', 'waiting_review', 'approved', 'corrective', 'waiting_final', 'closed'];
    $search = request()->query('search');
    $selectedStatus = request()->query('status');
    $ordered = $records->sortBy(fn ($row) => match ($row->status) {
        'revision_requested', 'three_c_rejected' => 0,
        'investigation' => 1,
        'waiting_review' => 2,
        default => 3,
    });
    $perPage = 5;
    $lastPage = max(1, (int) ceil($ordered->count() / $perPage));
    $requestedPage = filter_var(request()->query('response_page'), FILTER_VALIDATE_INT);
    $page = min($lastPage, max(1, $requestedPage ?: 1));
@endphp

<section class="qic-card" aria-label="Daftar respons 3C">
    <p class="qic-small qic-muted">{{ $ordered->count() }} issue · Revisi dan penyusunan 3C tampil lebih dulu.</p>
    <form method="GET" action="{{ route('auto-line.responses.index') }}" class="qic-filters">
        <label class="qic-field">Cari issue
            <input type="search" name="search" value="{{ is_string($search) ? $search : '' }}" placeholder="Kode issue, material, atau deskripsi">
        </label>
        <label class="qic-field">Status issue
            <select name="status">
                <option value="">Semua status</option>
                @foreach ($filterStatuses as $status)
                    <option value="{{ $status }}" @selected($selectedStatus === $status)>{{ $statuses[$status][0] }}</option>
                @endforeach
            </select>
        </label>
        <div class="qic-actions">
            <button class="qic-button" type="submit">Terapkan</button>
            <a class="qic-button qic-secondary" href="{{ route('auto-line.responses.index') }}">Reset</a>
        </div>
    </form>

    @if ($ordered->isEmpty())
        <p class="qic-muted">Belum ada issue untuk respons 3C yang sesuai dengan filter.</p>
    @else
        <div class="qic-table-scroll" role="region" aria-label="Respons 3C" tabindex="0">
            <table>
                <thead><tr><th scope="col">Issue</th><th scope="col">Material / Defect</th><th scope="col">Status</th><th scope="col">Versi 3C</th><th scope="col">Aksi</th></tr></thead>
                <tbody>
                    @foreach ($ordered->forPage($page, $perPage) as $row)
                        @php
                            $latestResponse = $row->responses->first();
                            [$statusLabel, $tone] = $statuses[$row->status];
                        @endphp
                        <tr>
                            <td><a href="{{ route('auto-line.issues.show', ['issue' => $row->code]) }}">{{ $row->code }}</a></td>
                            <td>{{ $row->material_name ?? $row->material }}<br><span class="qic-small qic-muted">{{ $row->defect }}</span></td>
                            <td><span class="qic-badge {{ $tone }}">{{ $statusLabel }}</span></td>
                            <td>{{ $latestResponse ? 'Versi '.$latestResponse->version : 'Belum ada' }}</td>
                            <td>
                                @if (in_array($row->status, $editableStatuses, true))
                                    <a class="qic-button qic-small-button" href="{{ route('auto-line.responses.create', ['issue' => $row->code]) }}">{{ $latestResponse ? 'Revisi 3C' : 'Susun 3C' }}</a>
                                @else
                                    <a class="qic-button qic-secondary qic-small-button" href="{{ route('auto-line.responses.show', ['issue' => $row->code]) }}">Lihat 3C</a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if ($lastPage > 1)
            <nav class="qic-issue-pages" aria-label="Halaman respons 3C">
                <span class="qic-small qic-muted">Halaman {{ $page }} dari {{ $lastPage }}</span>
                <div class="qic-inline-actions">
                    @if ($lastPage > 1)
                    @if ($page > 1)
                        <a class="qic-button qic-secondary qic-small-button" href="{{ request()->fullUrlWithQuery(['response_page' => $page - 1]) }}" aria-label="Halaman sebelumnya">‹</a>
                    @else
                        <button type="button" class="qic-button qic-secondary qic-small-button" aria-label="Halaman sebelumnya" disabled>‹</button>
                    @endif
                    @if ($page < $lastPage)
                        <a class="qic-button qic-secondary qic-small-button" href="{{ request()->fullUrlWithQuery(['response_page' => $page + 1]) }}" aria-label="Halaman berikutnya">›</a>
                    @else
                        <button type="button" class="qic-button qic-secondary qic-small-button" aria-label="Halaman berikutnya" disabled>›</button>
                    @endif
                    @endif
                </div>
            </nav>
        @endif
    @endif
</section>
