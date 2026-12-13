<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan {{ $record->code }} · QICResolve</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #edf3f5; color: #15374a; font: 14px/1.5 system-ui, sans-serif; }
        main { max-width: 1040px; margin: auto; padding: 24px; }
        header, section { background: white; border: 1px solid #dce7eb; border-radius: 12px; padding: 16px; margin-bottom: 14px; }
        h1, h2 { margin: 0 0 12px; }
        h2 { font-size: 18px; }
        nav { display: flex; flex-wrap: wrap; gap: 8px; }
        nav a, nav button { padding: 8px 12px; border-radius: 7px; border: 1px solid #08758a; background: white; color: #07576a; font: inherit; cursor: pointer; }
        .table-wrap { overflow-x: auto; }
        table { border-collapse: collapse; width: 100%; }
        th, td { padding: 7px; border-bottom: 1px solid #e4ebee; text-align: left; vertical-align: top; white-space: pre-wrap; overflow-wrap: anywhere; }
        th { background: #edf5f6; }
        .report-key-values { table-layout: fixed; }
        .report-key-values th { width: clamp(120px, 28%, 190px); white-space: normal; overflow-wrap: normal; background: #f6fafb; font-weight: 600; }
        .report-evidence-modal { width: min(600px, calc(100% - 24px)); max-height: calc(100dvh - 24px); padding: 14px; border: 1px solid #dce7eb; border-radius: 12px; color: inherit; }
        .report-evidence-modal::backdrop { background: rgb(18 56 75 / 18%); }
        .report-evidence-head { display: flex; align-items: start; justify-content: space-between; gap: 12px; }
        .report-evidence-head h2 { overflow-wrap: anywhere; }
        .report-evidence-head button { border: 0; background: transparent; font-size: 22px; cursor: pointer; }
        .report-evidence-modal img { display: block; width: auto; max-width: 100%; max-height: 62dvh; margin: auto; object-fit: contain; }
        .report-evidence-modal iframe { display: block; width: 100%; height: 62dvh; border: 0; }
        .report-gallery { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
        .report-attachment { min-width: 0; margin: 0; padding: 10px; background: #f5fafb; border: 1px solid #dbe9ec; border-radius: 10px; break-inside: avoid; }
        .report-attachment img { display: block; width: 100%; height: 180px; object-fit: contain; background: white; border-radius: 7px; }
        .report-attachment a:has(img) { display: block; cursor: zoom-in; }
        .report-attachment figcaption { margin-top: 8px; overflow-wrap: anywhere; font-size: 12px; }
        .report-attachment figcaption strong { display: block; color: #07576a; }
        .report-brand { border-top: 1px solid #c8e0e4; padding: 10px 0; text-align: center; color: #12384b; font-weight: 750; letter-spacing: .04em; }
        @media screen and (max-width: 480px) { .report-gallery { grid-template-columns: minmax(0, 1fr); } }
        .embedded main { padding: 12px; }
        .report-updated-label { display: none; }
        @media screen {
            #qic-updated-report:target { outline: 2px solid #369da3; outline-offset: 4px; }
            #qic-updated-report:target .report-updated-label { display: block; }
        }
        @media print {
            body { background: white; }
            main, .embedded main { max-width: none; padding: 0; }
            nav, .report-evidence-modal, .report-document-action { display: none; }
            .report-attachment img { height: 44mm; }
            .report-brand { break-inside: avoid; }
            header, section { border: 0; padding: 0; }
            h2 { break-after: avoid; }
            tr { break-inside: avoid; }
            .table-wrap { overflow: visible; }
        }
    </style>
    @fluxAppearance
    @include('partials.qic-color-theme')
</head>
<body class="qic-closure-report {{ $embedded ? 'embedded' : '' }}">
<main>
    <header id="qic-updated-report">
        @include('qic-server.update-back')
        <strong class="report-updated-label">Laporan penutupan diperbarui</strong>
        <h1>Laporan Penutupan · {{ $record->code }}</h1>
        <p>{{ $record->material_name ?? $record->material }} · QICResolve</p>
    </header>
    @php
        $attachmentLabels = [
            'defect' => 'Foto Defect', 'label' => 'Label Material', 'source_label' => 'Label Sumber',
            'investigation' => 'Bukti Investigasi', 'response' => 'Bukti Respons 3C',
            'corrective' => 'Bukti Tindakan Korektif', 'reference' => 'Referensi',
        ];
    @endphp
    @foreach ($sections as $title => $rows)
        @continue($title === 'Lampiran bukti')
        @php
            $hasColumnHeaders = $title === 'Pengukuran SLA simulasi';
        @endphp
        <section>
            <h2>{{ $title }}</h2>
            <div class="table-wrap">
                <table @unless ($hasColumnHeaders) class="report-key-values" @endunless>
                    @if ($hasColumnHeaders)
                        <thead><tr>@foreach (array_shift($rows) as $heading)<th scope="col">{{ $heading }}</th>@endforeach</tr></thead>
                    @endif
                    <tbody>
                        @foreach ($rows as $cells)
                            <tr>
                                @foreach ($cells as $cell)
                                    @if (! $hasColumnHeaders && $loop->first && count($cells) > 1)
                                        <th scope="row">{{ $cell }}</th>
                                    @else
                                        <td @if (! $hasColumnHeaders && count($cells) === 1) colspan="2" @endif>{{ $cell }}</td>
                                    @endif
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endforeach
    <section aria-labelledby="report-attachments-title">
        <h2 id="report-attachments-title">Lampiran Bukti</h2>
        @if ($record->evidence->isEmpty())
            <p>Belum ada bukti yang tercatat.</p>
        @else
            <div class="report-gallery">
                @foreach ($record->evidence as $attachment)
                    @php
                        $isImage = str_starts_with($attachment->mime ?? '', 'image/');
                        $attachmentUrl = route('qic.evidence.show', $attachment);
                    @endphp
                    <figure class="report-attachment">
                        @if ($isImage)
                            <a href="{{ $attachmentUrl }}" target="_blank" rel="noopener" data-report-evidence
                                data-type="{{ $attachment->mime }}" data-name="{{ $attachment->original_name }}"
                                aria-label="Perbesar foto {{ $attachment->original_name }}">
                                <img src="{{ $attachmentUrl }}" alt="{{ $attachmentLabels[$attachment->category] ?? $attachment->category }}">
                            </a>
                        @endif
                        <figcaption>
                            <strong>{{ $attachmentLabels[$attachment->category] ?? $attachment->category }}</strong>
                            {{ $attachment->original_name }}
                            @unless ($isImage)
                                <div class="report-document-action">
                                    <a href="{{ $attachmentUrl }}" target="_blank" rel="noopener" data-report-evidence
                                        data-type="{{ $attachment->mime }}" data-name="{{ $attachment->original_name }}">Buka dokumen</a>
                                </div>
                            @endunless
                        </figcaption>
                    </figure>
                @endforeach
            </div>
        @endif
    </section>
    <footer class="report-brand">QICResolve</footer>
    @unless ($embedded)
        <nav aria-label="Aksi laporan">
            <a href="{{ route('quality.reports') }}">Kembali ke Laporan</a>
            @if (class_exists(\ZipArchive::class))
                <a href="{{ route('quality.reports.show', ['issue' => $record->code, 'format' => 'xlsx']) }}">Unduh Excel</a>
            @endif
            <button type="button" onclick="window.print()">Cetak / Simpan PDF</button>
        </nav>
    @endunless
</main>
<dialog class="report-evidence-modal" aria-labelledby="report-evidence-title">
    <div class="report-evidence-head">
        <h2 id="report-evidence-title">Pratinjau Bukti</h2>
        <button type="button" aria-label="Tutup pratinjau">×</button>
    </div>
    <div data-evidence-content></div>
</dialog>
<script>
    (() => {
        const dialog = document.querySelector('.report-evidence-modal');
        if (typeof dialog.showModal !== 'function') return;
        const title = dialog.querySelector('h2');
        const content = dialog.querySelector('[data-evidence-content]');

        document.querySelectorAll('[data-report-evidence]').forEach(link => {
            link.addEventListener('click', event => {
                if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
                const isImage = link.dataset.type.startsWith('image/');
                if (!isImage && link.dataset.type !== 'application/pdf') return;
                event.preventDefault();

                const preview = document.createElement(isImage ? 'img' : 'iframe');
                title.textContent = link.dataset.name || 'Pratinjau Bukti';
                if (isImage) {
                    preview.alt = title.textContent;
                } else {
                    preview.title = title.textContent;
                }
                preview.src = link.href;
                content.replaceChildren(preview);
                dialog.showModal();
            });
        });

        dialog.querySelector('button').addEventListener('click', () => dialog.close());
        dialog.addEventListener('click', event => {
            if (event.target !== dialog) return;
            const rect = dialog.getBoundingClientRect();
            if (event.clientX < rect.left || event.clientX > rect.right ||
                event.clientY < rect.top || event.clientY > rect.bottom) dialog.close();
        });
        dialog.addEventListener('close', () => content.replaceChildren());
    })();
</script>
@include('qic-server.photo-modal-compatible')
</body>
</html>
