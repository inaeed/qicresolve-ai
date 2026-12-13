<?php

namespace App\Http\Controllers;

use App\Models\QicIssue;
use App\Services\QicClosureWorkbook;
use App\Services\QicIssueSlaService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class QicClosureReportController extends Controller
{
    public function show(Request $request, string $issue, QicIssueSlaService $sla): View|BinaryFileResponse
    {
        $record = QicIssue::visibleTo($request->user())
            ->where('code', $issue)->where('status', 'closed')
            ->with(['reporter', 'owner', 'audits.actor', 'responses.author', 'evidence'])
            ->firstOrFail();

        $closure = $record->audits->first(fn ($audit) => $audit->to_status === 'closed' && $audit->from_status !== 'closed');
        $formatDate = fn ($date) => $date ? CarbonImmutable::parse($date)->setTimezone('Asia/Jakarta')->format('d/m/Y H:i') : '—';
        $reviewLabels = ['approve' => 'Disetujui', 'revise' => 'Perlu revisi', 'reject_3c' => 'Ditolak'];
        $summary = $sla->summarize($record);
        $sections = [
            'Informasi issue' => [
                ['Kode issue', $record->code],
                ['Material', $record->material],
                ['Nama material', $record->material_name ?? '—'],
                ['Batch / Lot', $record->batch ?? '—'],
                ['Defect', $record->defect],
                ['Jumlah reject', (string) $record->quantity.' pcs'],
                ['Kejadian (WIB)', $formatDate($record->occurred_at)],
                ['Pelapor', $record->reporter?->name ?? '—'],
                ['Pemilik proses', $record->owner?->name ?? '—'],
                ['Deskripsi', $record->description],
                ['Catatan sumber', $record->source_note ?? '—'],
            ],
            'Investigasi dan tindakan' => [
                ['Investigasi', $record->investigation ?? '—'],
                ['Containment', $record->containment ?? '—'],
                ['Tindakan korektif', $record->corrective_action ?? '—'],
                ['Hasil tindakan', $record->corrective_result ?? '—'],
            ],
        ];

        foreach ($record->responses as $response) {
            $sections['Respons 3C · Versi '.$response->version] = [
                ['Penyusun', $response->author?->name ?? '—'],
                ['Dikirim (WIB)', $formatDate($response->created_at)],
                ['Concern', $response->concern],
                ['Cause', $response->cause],
                ['Countermeasure', $response->countermeasure],
                ['Keputusan Quality', $reviewLabels[$response->decision] ?? '—'],
                ['Catatan review', $response->review_note ?? '—'],
            ];
        }
        if ($record->responses->isEmpty()) {
            $sections['Respons 3C'] = [['Keterangan', 'Belum ada respons yang tercatat.']];
        }

        $slaLabels = ['on_track' => 'Dalam batas', 'at_risk' => 'Mendekati batas', 'compliant' => 'Tepat waktu', 'violation' => 'Pelanggaran'];
        $sections['Pengukuran SLA simulasi'] = [['Tahap', 'Siklus', 'Target (menit)', 'Aktual (menit)', 'Status', 'Pengukuran']];
        foreach ($summary['measurements'] as $measurement) {
            $sections['Pengukuran SLA simulasi'][] = [
                $measurement['name'], $measurement['cycle'], $measurement['target_minutes'],
                $measurement['actual_minutes'], $slaLabels[$measurement['status']] ?? $measurement['status'],
                match ($measurement['measurement_state']) {
                    'running' => 'Berjalan', 'stopped' => 'Dihentikan', 'completed' => 'Selesai', default => '—',
                },
            ];
        }
        foreach ($summary['warnings'] as $warning) {
            $sections['Catatan SLA'][] = [$warning];
        }

        $sections['Penutupan issue'] = [
            ['Status', 'Selesai'],
            ['Ditutup (WIB)', $formatDate($closure?->created_at)],
            ['Verifikator', $closure?->actor?->name ?? '—'],
            ['Catatan akhir', $closure?->note ?? '—'],
        ];
        $sections['Lampiran bukti'] = [['Kategori', 'Berkas', 'ID bukti']];
        foreach ($record->evidence as $evidence) {
            $sections['Lampiran bukti'][] = [$evidence->category, $evidence->original_name, $evidence->id];
        }
        if ($request->query('format') === 'xlsx') {
            abort_unless(class_exists(\ZipArchive::class), 503, 'Aktifkan ekstensi PHP zip atau gunakan Cetak / Simpan PDF.');

            return response()->download(
                app(QicClosureWorkbook::class)->create($record->code, $sections),
                'Laporan-'.$record->code.'.xlsx',
                ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'Cache-Control' => 'private, no-store']
            )->deleteFileAfterSend();
        }

        $embedded = $request->query('view') === 'modal';

        return view('qic-server.closure-report', compact('record', 'sections', 'embedded'));
    }
}
