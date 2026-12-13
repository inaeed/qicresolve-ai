<?php

namespace App\Services;

use RuntimeException;

class QicQualityAssistantService
{
    public function suggest(array $facts, array $allowedActions): array
    {
        $files = $facts['evidence_metadata_only'] ?? [];
        $evidence = array_column($files, 'category');
        $response = $facts['latest_three_c'] ?? [];
        $hasComplaintEvidence = in_array('defect', $evidence, true) && in_array('label', $evidence, true);
        $hasResponseEvidence = isset($response['id']) && array_filter(
            $files,
            fn ($file) => $file['category'] === 'response' && (int) $file['response_id'] === (int) $response['id']
        ) !== [];
        $hasThreeC = filled($response['concern'] ?? null)
            && filled($response['cause'] ?? null)
            && filled($response['countermeasure'] ?? null);
        $hasCorrective = filled($facts['corrective_result'] ?? null) && in_array('corrective', $evidence, true);

        $missingComplaint = array_diff(['defect', 'label'], $evidence);
        $missingThreeC = array_map(
            fn ($field) => ucfirst($field),
            array_filter(['concern', 'cause', 'countermeasure'], fn ($field) => blank($response[$field] ?? null))
        );
        if (! $hasResponseEvidence) {
            $missingThreeC[] = 'lampiran bukti pada versi 3C terbaru';
        }
        $missingCorrective = [];
        if (blank($facts['corrective_result'] ?? null)) {
            $missingCorrective[] = 'hasil tindakan korektif';
        }
        if (! in_array('corrective', $evidence, true)) {
            $missingCorrective[] = 'lampiran bukti tindakan';
        }

        [$action, $reason, $reviewRequired] = match ($facts['status'] ?? null) {
            'waiting_verification' => $hasComplaintEvidence
                ? ['verify', 'Foto defect dan label material tercatat pada complaint. Fokus verifikasi Quality mencakup kecocokan defect, identitas material, dan lot.', true]
                : ['return_info', 'Mohon lengkapi '.implode(' dan ', array_map(
                    fn ($category) => $category === 'defect' ? 'foto defect' : 'label material',
                    $missingComplaint
                )).'. Bukti tersebut diperlukan untuk verifikasi complaint.', false],
            'waiting_review' => $hasThreeC && $hasResponseEvidence
                ? ['approve', 'Concern, Cause, Countermeasure, dan lampiran versi terbaru tercatat. Fokus review Quality mencakup dukungan bukti terhadap Cause dan kesesuaian Countermeasure dengan penyebab yang terverifikasi.', true]
                : ['revise', 'Mohon lengkapi '.implode(', ', $missingThreeC).' sebelum mengajukan ulang respons 3C.', false],
            'waiting_final' => $hasCorrective
                ? ['close', 'Hasil tindakan korektif dan lampirannya tercatat. Fokus review akhir Quality mencakup perbandingan hasil verifikasi dengan kriteria penerimaan.', true]
                : ['return_corrective', 'Mohon lengkapi '.implode(' dan ', $missingCorrective).' sebelum mengajukan ulang tindakan korektif.', false],
            default => throw new RuntimeException('Tahap issue tidak mendukung evaluasi lokal.'),
        };

        if (! in_array($action, $allowedActions, true)) {
            throw new RuntimeException('Rekomendasi tidak sesuai tahap issue.');
        }

        return [
            'recommended_action' => $reviewRequired ? null : $action,
            'review_action' => $reviewRequired ? $action : null,
            'reason' => $reason,
            'note' => $reason,
        ];
    }
}
