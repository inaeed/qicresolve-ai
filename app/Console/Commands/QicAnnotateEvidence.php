<?php

namespace App\Console\Commands;

use App\Models\QicEvidence;
use App\Services\QicDefectDetectionService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class QicAnnotateEvidence extends Command
{
    protected $signature = 'qic:evidence-annotate {id : ID foto defect}';

    protected $description = 'Simpan hasil YOLOX untuk satu foto defect yang sudah diunggah';

    public function handle(QicDefectDetectionService $detector): int
    {
        $evidence = QicEvidence::query()->where('category', 'defect')->find($this->argument('id'));
        $disk = Storage::disk('local');

        if (! $evidence || ! $disk->exists($evidence->path)) {
            $this->error('Foto defect tidak ditemukan.');

            return self::FAILURE;
        }

        if ($evidence->detections) {
            $this->info('Foto sudah memiliki kotak deteksi.');

            return self::SUCCESS;
        }

        $result = $detector->detectPath($disk->path($evidence->path));
        if ($result['state'] !== 'ready' || $result['detections'] === []) {
            $this->error($result['state'] === 'ready'
                ? 'YOLOX tidak menemukan kandidat pada ambang deteksi saat ini.'
                : 'YOLOX belum bisa dijalankan. Periksa konfigurasi Python dan model.');

            return self::FAILURE;
        }

        $evidence->update(['detections' => $result['detections']]);
        $this->info('Kotak deteksi disimpan untuk foto #'.$evidence->id.'.');

        return self::SUCCESS;
    }
}
