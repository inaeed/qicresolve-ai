<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Symfony\Component\Process\Exception\ExceptionInterface;
use Symfony\Component\Process\Process;

class QicEvidenceExtractionService
{
    public function __construct(private QicDefectDetectionService $detector) {}

    public function extract(UploadedFile $defect, UploadedFile $label): array
    {
        $fixture = $this->matchDemoPhoto($defect);
        $isPdf = $label->getMimeType() === 'application/pdf';
        $path = $label->getPathname();
        $referencePdf = $isPdf ? null : $this->matchDemoLabel($path);
        $text = $this->readLabel($referencePdf ?? $path, $isPdf || $referencePdf !== null);
        if ($text === '' && $referencePdf !== null) {
            $text = $this->readLabel($path, false);
        }

        $partNumber = $this->labelField($text, ['Material / Part No', 'Material / Part Number', 'Kode Material', 'Part Number', 'Part No']);
        $name = $this->labelField($text, ['Nama Material', 'Material Name']);
        $lot = $this->labelField($text, ['Batch / Lot No', 'Batch / Lot', 'Batch', 'Lot No', 'Lot']);
        $material = $this->readIdentifier($partNumber);
        $batch = $this->readIdentifier($lot);

        $result = $this->detector->detect($defect);
        $detections = $result['detections'];
        $labels = array_values(array_unique(array_column($detections, 'label')));
        $singleLabel = count($labels) === 1 ? $labels[0] : null;
        $notes = match (true) {
            $singleLabel !== null => 'Usulan model visual lokal. Periksa area yang ditandai pada foto.',
            $labels !== [] => 'Model mengusulkan beberapa jenis defect. Periksa area yang ditandai dan isi jenis defect secara manual.',
            $result['state'] === 'unavailable' => 'YOLOX belum bisa dijalankan. Periksa lokasi model dan Python atau uji deteksi di terminal.',
            default => 'YOLOX berjalan, tetapi tidak menemukan kandidat pada ambang deteksi. Kotak tidak ditampilkan.',
        };

        if ($labels === [] && $fixture !== null) {
            $notes .= ' Jenis dan deskripsi berasal dari anotasi foto simulasi yang sama persis.';
        }

        if ($text === '') {
            $notes .= ' Pembaca label tidak menghasilkan teks. Periksa Tesseract untuk foto atau pdftotext untuk PDF.';
        } elseif ($material === null || $name === null || $batch === null) {
            $notes .= ' Sebagian data label belum terbaca. Coba foto label yang lebih tajam atau PDF asli.';
        }

        $description = $singleLabel !== null
            ? 'Pemeriksaan visual awal pada foto mengindikasikan kemungkinan '.mb_strtolower($singleLabel)
                .' pada area yang ditandai. Konfirmasi kondisi material melalui pemeriksaan langsung.'
            : ($labels === [] ? ($fixture['description'] ?? null) : null);

        if ($description !== null) {
            $metadata = array_filter([
                $material !== null ? 'Kode material '.$material : null,
                $name !== null ? 'nama material '.$name : null,
                $batch !== null ? 'batch '.$batch : null,
            ]);
            if ($metadata !== []) {
                $description .= ' Data dari label: '.implode(', ', $metadata).'.';
            }
        }

        return [
            'material' => $material,
            'material_name' => $name,
            'batch' => $batch,
            'defect' => $singleLabel ?? ($labels === [] ? ($fixture['defect'] ?? null) : null),
            'description' => $description,
            'detections' => $detections,
            'notes' => $notes,
        ];
    }

    private function readLabel(string $path, bool $isPdf): string
    {
        $command = $isPdf
            ? [config('qic_local_ai.pdftotext'), '-f', '1', '-l', '1', '-layout', '-enc', 'UTF-8', $path, '-']
            : [config('qic_local_ai.tesseract'), $path, 'stdout', '--psm', '6'];

        try {
            $process = new Process($command, timeout: 12);
            $process->run();

            return $process->isSuccessful() ? $process->getOutput() : '';
        } catch (ExceptionInterface) {
            return '';
        }
    }

    private function labelField(string $text, array $headings): ?string
    {
        $values = [];

        foreach (preg_split('/\R/u', $text) ?: [] as $line) {
            foreach ($headings as $heading) {
                $pattern = implode('\h*', array_map(
                    fn ($character) => preg_quote($character, '~'),
                    str_split(str_replace(' ', '', $heading))
                ));

                if (preg_match('~^\h*[|¦]?\h*'.$pattern.'\.?(?:\h*[:|¦]\h*|\h+)([^|¦]{1,180})\h*[|¦]?\h*$~iu', $line, $match)) {
                    $value = trim($match[1]);
                    if ($value !== '' && ! preg_match('/^(?:no\.?|number)(?:\h|$)/i', $value)) {
                        $values[] = $value;
                    }
                    break;
                }
            }
        }

        $values = array_unique($values);

        return count($values) === 1 ? reset($values) : null;
    }

    private function readIdentifier(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = preg_replace('~\h*([-_./])\h*~', '$1', $value);

        return preg_match('~^[a-z0-9]+(?:[-_./][a-z0-9]+)*$~iD', $value) ? $value : null;
    }

    private function matchDemoLabel(string $path): ?string
    {
        $digest = hash_file('sha256', $path);
        $directory = database_path('seed-data/qicresolve/labels');

        foreach (glob($directory.'/label-*.png') ?: [] as $reference) {
            $pdf = substr($reference, 0, -4).'.pdf';
            if ($digest && is_readable($pdf) && hash_file('sha256', $reference) === $digest) {
                return $pdf;
            }
        }

        return null;
    }

    private function matchDemoPhoto(UploadedFile $photo): ?array
    {
        $directory = database_path('seed-data/qicresolve');
        $manifest = $directory.'/manifest.json';

        if (! is_readable($manifest)) {
            return null;
        }

        $digest = hash_file('sha256', $photo->getPathname());
        $rows = json_decode(file_get_contents($manifest), true);

        foreach ($rows ?? [] as $row) {
            $reference = $directory.'/defects/'.basename($row['file']);
            if ($digest && is_readable($reference) && hash_file('sha256', $reference) === $digest) {
                return $row;
            }
        }

        return null;
    }
}
