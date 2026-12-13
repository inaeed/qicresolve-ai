<?php

use App\Services\QicQualityAssistantService;
use Tests\TestCase;

uses(TestCase::class);

test('it routes a factual draft to verification without recommending approval of the complaint', function () {
    $draft = (new QicQualityAssistantService)->suggest([
        'status' => 'waiting_verification',
        'evidence_metadata_only' => [['category' => 'defect'], ['category' => 'label']],
    ], ['verify', 'return_info']);

    expect($draft['recommended_action'])->toBeNull();
    expect($draft['review_action'])->toBe('verify');
    expect($draft['note'])->toContain('Foto defect dan label material tercatat');
});

test('it identifies only the missing item in the return note', function () {
    $draft = (new QicQualityAssistantService)->suggest([
        'status' => 'waiting_verification',
        'evidence_metadata_only' => [['category' => 'defect']],
    ], ['verify', 'return_info']);

    expect($draft['recommended_action'])->toBe('return_info');
    expect($draft['note'])->toContain('lengkapi label material')->not->toContain('lengkapi foto defect');
});
