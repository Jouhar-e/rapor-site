<?php

use App\Models\BackupHistory;
use App\Models\Grade;
use App\Models\GradePredicate;
use App\Models\GradingSetting;
use App\Services\BackupService;
use App\Services\GradeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('menghitung nilai akhir berdasarkan bobot lalu menentukan predikat', function () {
    GradingSetting::factory()->create([
        'task_percentage' => 40,
        'pts_percentage' => 20,
        'pas_percentage' => 25,
        'practice_percentage' => 15,
        'rounding_digits' => 0,
    ]);

    GradePredicate::factory()->create([
        'min_score' => 75,
        'max_score' => 89,
        'predicate' => 'B',
    ]);

    $grade = Grade::factory()->create([
        'task_score' => 80,
        'pts_score' => 90,
        'pas_score' => 100,
        'practice_score' => 80,
    ]);

    $result = app(GradeService::class)->calculateAndSave($grade);

    expect((float) $result->final_score)->toBe(87.0)
        ->and($result->predicate)->toBe('B');
});

it('membuat snapshot otomatis sebelum restore dan menolak file SQL kosong', function () {
    Storage::fake('local');
    Storage::disk('local')->makeDirectory('backups');

    $service = app(BackupService::class);
    $emptyPath = Storage::disk('local')->path('backups/kosong.sql');
    file_put_contents($emptyPath, '-- tidak ada perintah SQL');

    expect($service->restore($emptyPath))->toBeFalse()
        ->and(BackupHistory::count())->toBe(0);

    $validPath = Storage::disk('local')->path('backups/restore-probe.sql');
    file_put_contents($validPath, 'CREATE TABLE restore_probe (id INTEGER);');

    expect($service->restore($validPath))->toBeTrue()
        ->and(BackupHistory::where('type', 'database')->where('status', 'completed')->count())->toBe(1)
        ->and(collect(DB::select("SELECT name FROM sqlite_master WHERE name = 'restore_probe'")))->not->toBeEmpty();
});
