@php
    $closedReports = $records->where('status', 'closed');
@endphp
<section class="qic-card">
    <div class="qic-page-heading">
        <h2>Laporan Issue Selesai</h2>
        <span class="qic-small qic-muted">{{ $closedReports->count() }} laporan</span>
    </div>
    <form class="qic-inline-actions" action="{{ route('quality.reports') }}" method="GET">
        <label class="qic-field">Cari laporan
            <input type="search" name="search" placeholder="Kode issue atau material" value="{{ is_string(request()->query('search')) ? request()->query('search') : '' }}">
        </label>
        <button class="qic-button" type="submit">Cari</button>
        <a class="qic-button qic-secondary" href="{{ route('quality.reports') }}">Reset</a>
    </form>
    @if ($closedReports->isEmpty())
        <p class="qic-muted">Belum ada laporan issue selesai yang sesuai.</p>
    @else
        <div class="qic-table-scroll" role="region" aria-label="Laporan issue selesai" tabindex="0">
            <table data-qic-page-size="5">
                <thead><tr><th>Issue</th><th>Material</th><th>Defect</th><th>Reject</th><th>Ditutup (WIB)</th><th>Aksi</th></tr></thead>
                <tbody>
                    @foreach ($closedReports as $record)
                        @php
                            $rowUpdateCount = $listUpdates->get($record->id, collect())->count();
                            $closure = $record->audits->first(fn ($audit) => $audit->to_status === 'closed' && $audit->from_status !== 'closed');
                        @endphp
                        <tr @class(['qic-unread-row' => $rowUpdateCount > 0])>
                            <td>{{ $record->code }} @include('qic-server.row-update')</td>
                            <td>{{ $record->material_name ?? $record->material }}</td>
                            <td>{{ $record->defect }}</td>
                            <td>{{ $record->quantity }} pcs</td>
                            <td>{{ $closure?->created_at?->copy()->setTimezone('Asia/Jakarta')->format('d/m/Y H:i') ?? '—' }}</td>
                            <td>
                                @if ($rowUpdateCount)
                                    <a href="{{ request()->fullUrlWithQuery(['qic_read' => $record->code]) }}">Lihat pembaruan</a>
                                @else
                                    <a href="{{ route('quality.reports.show', ['issue' => $record->code]) }}"
                                        data-qic-report-preview="{{ route('quality.reports.show', ['issue' => $record->code, 'view' => 'modal']) }}"
                                        data-qic-report-download="{{ route('quality.reports.show', ['issue' => $record->code, 'format' => 'xlsx']) }}">Lihat laporan</a>
                                @endif
                                @if (class_exists(\ZipArchive::class))
                                    · <a href="{{ route('quality.reports.show', ['issue' => $record->code, 'format' => 'xlsx']) }}">Excel</a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
<div class="qic-role-intro"><h2>Ringkasan Quality Issue</h2><p>Rekap status issue dan jenis defect.</p></div>
<div class="qic-menu-grid"><section class="qic-card"><h3>Distribusi Status</h3><table class="qic-report-table" data-qic-page-size="5"><thead><tr><th>Status</th><th>Issue</th></tr></thead><tbody>@foreach($overview->groupBy('status') as $status=>$rows)<tr><td>{{ $statuses[$status][0] ?? $status }}</td><td>{{ $rows->count() }}</td></tr>@endforeach</tbody></table></section><section class="qic-card"><h3>Jenis Defect</h3><table class="qic-report-table" data-qic-page-size="5"><thead><tr><th>Defect</th><th>Issue</th><th>Reject</th></tr></thead><tbody>@foreach($overview->groupBy('defect') as $defect=>$rows)<tr><td>{{ $defect }}</td><td>{{ $rows->count() }}</td><td>{{ $rows->sum('quantity') }} pcs</td></tr>@endforeach</tbody></table><p class="qic-small qic-muted">Jumlah reject mengikuti input / simulasi, bukan hasil menghitung foto otomatis.</p></section></div>

<style>
    .qic-report-modal { width: min(960px, calc(100% - 24px)); padding: 16px; }
    .qic-report-modal iframe { display: block; width: 100%; height: min(62dvh, 640px); border: 1px solid #dce7eb; border-radius: 9px; background: white; }
    .qic-report-modal footer { display: flex; justify-content: flex-end; gap: 8px; flex-wrap: wrap; padding-top: 12px; }
</style>
<dialog class="qic-modal qic-report-modal" id="qic-report-modal" aria-labelledby="qic-report-modal-title">
    <h2 id="qic-report-modal-title">Pratinjau Laporan</h2>
    <iframe title="Isi laporan penutupan issue"></iframe>
    <footer>
        <button class="qic-button qic-secondary" type="button" data-report-close>Kembali</button>
        @if (class_exists(\ZipArchive::class))
            <a class="qic-button qic-secondary" data-report-download>Unduh Excel</a>
        @endif
        <button class="qic-button" type="button" data-report-print disabled>Cetak / Simpan PDF</button>
    </footer>
</dialog>
<script>
    (() => {
        const dialog = document.getElementById('qic-report-modal');
        if (!dialog || typeof dialog.showModal !== 'function') return;
        const frame = dialog.querySelector('iframe');
        const download = dialog.querySelector('[data-report-download]');
        const print = dialog.querySelector('[data-report-print]');

        document.querySelectorAll('[data-qic-report-preview]').forEach(link => {
            link.addEventListener('click', event => {
                if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
                event.preventDefault();
                print.disabled = true;
                frame.src = link.dataset.qicReportPreview;
                if (download) download.href = link.dataset.qicReportDownload;
                dialog.showModal();
            });
        });
        frame.addEventListener('load', () => {
            print.disabled = !dialog.open || !frame.contentDocument?.querySelector('main h1');
        });
        print.addEventListener('click', () => frame.contentWindow.print());
        dialog.querySelector('[data-report-close]').addEventListener('click', () => dialog.close());
        dialog.addEventListener('close', () => {
            print.disabled = true;
            frame.removeAttribute('src');
        });
    })();
</script>
