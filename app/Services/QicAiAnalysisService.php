<?php

namespace App\Services;

use RuntimeException;

class QicAiAnalysisService
{
    public function analyze(string $description): string
    {
        $facts = json_decode($description, true);

        if (! is_array($facts)) {
            throw new RuntimeException('Data issue tidak valid.');
        }

        $issue = implode(' · ', array_filter([
            $facts['material'] ?? null,
            $facts['defect'] ?? null,
            isset($facts['jumlah_reject_pcs']) ? $facts['jumlah_reject_pcs'].' pcs reject' : null,
        ]));

        return implode("\n\n", array_filter([
            $issue,
            $facts['description'] ?? null,
            filled($facts['investigation'] ?? null)
                ? 'Investigasi tercatat: '.$facts['investigation']
                : 'Hasil investigasi belum tercatat.',
            filled($facts['containment'] ?? null)
                ? 'Containment tercatat: '.$facts['containment']
                : 'Containment belum tercatat.',
            'Verifikasi foto defect dan label, lalu cocokkan temuan dengan catatan investigasi.',
        ]));
    }
}
