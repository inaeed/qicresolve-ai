<?php

namespace App\Services;

class QicQualityInsightService
{
    public function answer(string $question, array $context): array
    {
        $summary = $context['summary'];
        $issues = $context['issues'];
        $answer = $summary['issue_count'].' issue pada periode yang dipilih.';
        $question = mb_strtolower($question);
        preg_match_all('/\bQI-\d+\b/i', $question, $matches);
        $requested = array_map('strtoupper', $matches[0]);

        if ($requested !== []) {
            $issues = array_values(array_filter($issues, fn ($issue) => in_array($issue['code'], $requested, true)));
            $answer = $issues === []
                ? 'Kode issue tersebut tidak ditemukan pada periode yang dipilih.'
                : implode("\n", array_map(
                    fn ($issue) => implode(' · ', [$issue['code'], $issue['status'], $issue['material'], $issue['defect']]),
                    $issues
                ));
        } elseif (preg_match('/sla|terlambat|pelanggaran|prioritas/u', $question)) {
            $answer .= "\n".$summary['issues_with_any_violation'].' issue memiliki pelanggaran SLA tercatat.';
            $issues = array_values(array_filter($issues, fn ($issue) => in_array('violation', array_column($issue['sla'], 'status'), true)));
        } elseif (preg_match('/defect|cacat|tren|trend/u', $question)) {
            $defects = $summary['issues_by_defect'];
            arsort($defects);
            foreach (array_slice($defects, 0, 5, true) as $defect => $count) {
                $answer .= "\n".$defect.': '.$count.' issue.';
            }
        } else {
            foreach ($summary['issues_by_status'] as $status => $count) {
                $answer .= "\n".$status.': '.$count.' issue.';
            }
            $answer .= "\nAsisten lokal mendukung ringkasan status, defect, pelanggaran SLA, dan pencarian kode issue.";
        }

        return [
            'answer' => mb_substr($answer, 0, 12000),
            'issue_codes' => array_slice(array_column($issues, 'code'), 0, 10),
        ];
    }
}
