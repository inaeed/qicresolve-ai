<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Symfony\Component\Process\Exception\ExceptionInterface;
use Symfony\Component\Process\Process;

class QicDefectDetectionService
{
    private const LABELS = [
        'Pin konektor bengkok',
        'Goresan',
        'Penyok',
    ];

    public function detect(UploadedFile $photo): array
    {
        return $this->detectPath($photo->getPathname());
    }

    public function detectPath(string $path): array
    {
        $model = config('qic_local_ai.defect_model');

        if (! is_string($model) || ! is_file($model) || ! is_readable($model)) {
            return ['state' => 'unavailable', 'detections' => []];
        }

        $threshold = filter_var(config('qic_local_ai.defect_threshold'), FILTER_VALIDATE_FLOAT);
        if ($threshold === false || ! is_finite($threshold) || $threshold <= 0 || $threshold > 1) {
            $threshold = 0.65;
        }

        try {
            $process = new Process([
                config('qic_local_ai.python'),
                resource_path('ai/detect_defect.py'),
                $model,
                $path,
                '--threshold',
                (string) $threshold,
            ], timeout: 20);
            $process->run();
        } catch (ExceptionInterface) {
            return ['state' => 'unavailable', 'detections' => []];
        }

        $rows = $process->isSuccessful() ? json_decode($process->getOutput(), true) : null;
        if (! is_array($rows) || ! array_is_list($rows)) {
            return ['state' => 'unavailable', 'detections' => []];
        }

        $detections = [];
        foreach (array_slice($rows, 0, 20) as $row) {
            $class = $row['class_id'] ?? null;
            $box = $row['box'] ?? null;
            if (is_int($class) && isset(self::LABELS[$class]) && is_array($box) && count($box) === 4) {
                $detections[] = ['label' => self::LABELS[$class], 'box' => $box];
            }
        }

        return ['state' => 'ready', 'detections' => $detections];
    }
}
