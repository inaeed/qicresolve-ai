<?php

use App\Services\QicThreeCAssistantService;
use Tests\TestCase;

uses(TestCase::class);

test('it suggests a pin-specific draft when complaint evidence is complete', function () {
    $draft = (new QicThreeCAssistantService)->suggest([
        'bukti_awal_lengkap' => true,
        'defect' => 'Pin konektor bengkok',
        'material' => 'DUMMY-HCSR04-001',
        'jumlah_reject' => 2,
    ]);

    expect($draft['concern'])->toContain('DUMMY-HCSR04-001', '2 pcs reject', 'deformasi pin konektor');
    expect($draft['cause'])->toContain('Penyebab belum terverifikasi', 'Catat titik pertama deformasi');
    expect($draft['countermeasure'])->toContain('Pisahkan unit terdampak', 'verifikasi hasilnya bersama Quality');
});

test('it asks for missing evidence before suggesting a pin-specific cause', function () {
    $draft = (new QicThreeCAssistantService)->suggest([
        'bukti_awal_lengkap' => false,
        'defect' => 'Pin konektor bengkok',
    ]);

    expect($draft['cause'])->toContain('Belum dapat disarankan');
    expect($draft['countermeasure'])->toContain('Minta bukti yang kurang');
});

test('it resolves an alias to the relevant defect family', function () {
    $draft = (new QicThreeCAssistantService)->suggest([
        'bukti_awal_lengkap' => true,
        'defect' => 'SOLDER_BRIDGE',
    ]);

    expect($draft['concern'])->toContain('indikasi hubung singkat');
});

test('it gives an investigation plan for a novel defect without claiming a cause', function () {
    $draft = (new QicThreeCAssistantService)->suggest([
        'bukti_awal_lengkap' => true,
        'defect' => 'Gejala baru setelah perpindahan stasiun',
        'hasil_investigasi' => 'Temuan muncul pada satu lot.',
        'containment' => 'Lot ditahan sementara.',
    ]);

    expect($draft['concern'])->toContain('Gejala baru setelah perpindahan stasiun');
    expect($draft['cause'])->toContain('Penyebab masih terbuka', 'Temuan muncul pada satu lot.');
    expect($draft['countermeasure'])->toContain('Lot ditahan sementara.', 'verifikasi efektivitas');
});
