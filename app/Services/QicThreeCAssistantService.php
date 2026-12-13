<?php

namespace App\Services;

class QicThreeCAssistantService
{
    public function suggest(array $facts): array
    {
        $rule = $this->rule($facts);
        $draft = config('qic_local_ai.three_c')[$rule];
        $observation = trim((string) ($facts['deskripsi_complaint'] ?? ''));
        $investigation = trim((string) ($facts['hasil_investigasi'] ?? ''));
        $containment = trim((string) ($facts['containment'] ?? ''));
        $review = trim((string) ($facts['respons_3c_terakhir']['catatan_quality'] ?? ''));
        $material = trim((string) ($facts['material'] ?? ''));
        $defect = trim((string) ($facts['defect'] ?? ''));
        $quantity = $facts['jumlah_reject'] ?? null;

        $summary = implode(' · ', array_filter([
            $material,
            $defect,
            $quantity > 0 ? $quantity.' pcs reject' : '',
        ]));

        return [
            'concern' => $this->join([$summary, $observation, $draft['concern']]),
            'cause' => $this->join([
                'Penyebab belum terverifikasi oleh sistem.',
                'Pemeriksaan yang diperlukan: '.$draft['cause'],
                $investigation !== '' ? "Catatan investigasi Auto Line untuk dicocokkan dengan bukti:\n".$investigation : '',
            ]),
            'countermeasure' => $this->join([
                $containment !== '' ? "Containment yang tercatat:\n".$containment : '',
                'Usulan tindak lanjut: '.$draft['countermeasure'],
                'Bukti untuk verifikasi: '.$draft['evidence'],
            ]),
            'notes' => mb_substr($this->join([
                sprintf('ATURAN-%02d. Bukti untuk diperiksa: %s', $rule, $draft['evidence']),
                $review !== '' ? 'Catatan Quality dari 3C terakhir: '.$review : '',
            ]), 0, 2000),
        ];
    }

    private function rule(array $facts): int
    {
        if (! ($facts['bukti_awal_lengkap'] ?? false)) {
            return 7;
        }

        $defect = mb_strtolower(trim((string) ($facts['defect'] ?? '')));
        $defect = preg_replace('/[\s_-]+/u', ' ', $defect) ?? $defect;
        $defect = trim($defect);

        foreach (config('qic_local_ai.three_c') as $rule => $draft) {
            if (in_array($defect, $draft['aliases'] ?? [], true)) {
                return $rule;
            }
        }

        if (str_contains($defect, 'dimensi')) {
            return $this->dimensionRule($facts['pengukuran'] ?? []);
        }

        if (! in_array($defect, ['goresan', 'penyok'], true)) {
            return 11;
        }

        // Gunakan lokasi terstruktur jika tersedia atau pernyataan lokasi defect yang jelas.
        $location = $facts['lokasi_defect'] ?? null;
        if ($location === null) {
            $description = (string) ($facts['deskripsi_complaint'] ?? '');
            preg_match_all('/\b'.$defect.'\h+(?:terlihat\h+|terdapat\h+)?(?:di|pada)\h+(tepi|sudut|permukaan|pad)\b/iu', $description, $matches);
            $locations = array_unique(array_map('mb_strtolower', $matches[1]));
            $location = count($locations) === 1 ? reset($locations) : null;
        }

        return match ([$defect, $location]) {
            ['goresan', 'tepi'] => 1,
            ['goresan', 'permukaan'] => 2,
            ['penyok', 'sudut'], ['penyok', 'tepi'], ['penyok', 'sudut_tepi'] => 3,
            ['penyok', 'permukaan'], ['penyok', 'pad'], ['penyok', 'permukaan_pad'] => 4,
            default => 9,
        };
    }

    private function dimensionRule(array $measurement): int
    {
        $feature = match ($measurement['fitur'] ?? null) {
            'panjang_lebar' => 5,
            'posisi_diameter_lubang' => 6,
            default => null,
        };

        if ($feature === null
            || blank($measurement['unit'] ?? null)
            || blank($measurement['referensi'] ?? null)
            || ! is_numeric($measurement['nilai'] ?? null)
            || ! is_numeric($measurement['min'] ?? null)
            || ! is_numeric($measurement['maks'] ?? null)
            || ! is_finite((float) $measurement['nilai'])
            || ! is_finite((float) $measurement['min'])
            || ! is_finite((float) $measurement['maks'])
            || $measurement['min'] > $measurement['maks']) {
            return 8;
        }

        return $measurement['nilai'] >= $measurement['min'] && $measurement['nilai'] <= $measurement['maks']
            ? 10
            : $feature;
    }

    private function join(array $paragraphs): string
    {
        return mb_substr(implode("\n\n", array_filter($paragraphs)), 0, 5000);
    }
}
