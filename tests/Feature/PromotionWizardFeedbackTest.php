<?php

use App\Filament\Pages\PromotionWizard;
use App\Models\AcademicYear;
use App\Models\Classes;
use App\Models\ClassLearner;
use App\Models\Learner;
use App\Models\User;
use Filament\Notifications\Livewire\Notifications;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    Role::findOrCreate('admin');

    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $this->actingAs($admin);
});

it('menampilkan notifikasi dan ringkasan setelah kenaikan kelas berhasil', function () {
    $sourceYear = AcademicYear::factory()->create([
        'name' => '2026/2027',
        'is_active' => true,
        'is_archived' => false,
    ]);
    $sourceClass = Classes::factory()->create(['name' => 'Kelas 10 A']);
    $destinationClass = Classes::factory()->create(['name' => 'Kelas 11 A']);
    $remainingClass = Classes::factory()->create(['name' => 'Kelas 10 B']);
    $learner = Learner::factory()->create(['status' => 'aktif']);
    $remainingLearner = Learner::factory()->create(['status' => 'aktif']);

    ClassLearner::factory()->create([
        'learner_id' => $learner->id,
        'class_id' => $sourceClass->id,
        'academic_year_id' => $sourceYear->id,
    ]);
    ClassLearner::factory()->create([
        'learner_id' => $remainingLearner->id,
        'class_id' => $remainingClass->id,
        'academic_year_id' => $sourceYear->id,
    ]);

    $test = Livewire::test(PromotionWizard::class)
        ->set('data.source_academic_year_id', $sourceYear->id)
        ->set('data.year_option', 'new')
        ->set('data.new_year_name', '2027/2028')
        ->set('data.new_year_start_date', '2027-07-01')
        ->set('data.new_year_end_date', '2028-06-30')
        ->set('data.mappings', [[
            'source_class_id' => $sourceClass->id,
            'destination_class_id' => $destinationClass->id,
        ]])
        ->call('save');

    $notification = Livewire::test(Notifications::class)
        ->instance()
        ->notifications
        ->first(fn ($notification): bool => $notification->getTitle() === 'Kenaikan kelas berhasil diproses.');

    $destinationYear = AcademicYear::where('name', '2027/2028')->firstOrFail();

    expect($notification)->not->toBeNull()
        ->and($notification->getBody())->toBe('1 warga belajar diproses dari 2026/2027 ke 2027/2028.')
        ->and($test->instance()->executionResult)->toMatchArray([
            'total_learners' => 1,
            'total_mappings' => 1,
            'source_year' => '2026/2027',
            'dest_year' => '2027/2028',
        ])
        ->and(ClassLearner::where('learner_id', $learner->id)
            ->where('class_id', $destinationClass->id)
            ->where('academic_year_id', $destinationYear->id)
            ->exists())->toBeTrue()
        ->and(DB::table('promotion_mappings')
            ->where('academic_year_id', $sourceYear->id)
            ->whereNotNull('promoted_at')
            ->exists())->toBeTrue()
        ->and($sourceYear->fresh()->is_archived)->toBeFalse()
        ->and($sourceYear->fresh()->is_active)->toBeFalse()
        ->and(ClassLearner::where('learner_id', $remainingLearner->id)
            ->where('class_id', $remainingClass->id)
            ->where('academic_year_id', $sourceYear->id)
            ->exists())->toBeTrue()
        ->and($destinationYear->is_active)->toBeTrue();
});

it('mempertahankan status tahun ajaran saat opsi aktivasi dan arsip dimatikan', function () {
    $sourceYear = AcademicYear::factory()->create([
        'name' => '2026/2027',
        'is_active' => true,
        'is_archived' => false,
    ]);
    $destinationYear = AcademicYear::factory()->create([
        'name' => '2027/2028',
        'is_active' => false,
        'is_archived' => false,
    ]);
    $sourceClass = Classes::factory()->create(['name' => 'Kelas 10 A']);
    $destinationClass = Classes::factory()->create(['name' => 'Kelas 11 A']);
    $learner = Learner::factory()->create(['status' => 'aktif']);

    ClassLearner::factory()->create([
        'learner_id' => $learner->id,
        'class_id' => $sourceClass->id,
        'academic_year_id' => $sourceYear->id,
    ]);

    Livewire::test(PromotionWizard::class)
        ->set('data.source_academic_year_id', $sourceYear->id)
        ->set('data.year_option', 'existing')
        ->set('data.dest_academic_year_id', $destinationYear->id)
        ->set('data.mappings', [[
            'source_class_id' => $sourceClass->id,
            'destination_class_id' => $destinationClass->id,
        ]])
        ->set('data.activate_target_year', false)
        ->set('data.archive_source_year', false)
        ->call('save');

    expect($sourceYear->fresh()->is_active)->toBeTrue()
        ->and($sourceYear->fresh()->is_archived)->toBeFalse()
        ->and($destinationYear->fresh()->is_active)->toBeFalse()
        ->and($destinationYear->fresh()->is_archived)->toBeFalse();
});

it('tidak memproses kenaikan kelas tanpa mapping dan menampilkan notifikasi', function () {
    $sourceYear = AcademicYear::factory()->create([
        'name' => '2026/2027',
        'is_active' => true,
        'is_archived' => false,
    ]);

    Livewire::test(PromotionWizard::class)
        ->set('data.source_academic_year_id', $sourceYear->id)
        ->set('data.year_option', 'new')
        ->set('data.new_year_name', '2027/2028')
        ->set('data.new_year_start_date', '2027-07-01')
        ->set('data.new_year_end_date', '2028-06-30')
        ->set('data.mappings', [])
        ->call('save');

    $notification = Livewire::test(Notifications::class)
        ->instance()
        ->notifications
        ->first(fn ($notification): bool => $notification->getTitle() === 'Kenaikan kelas tidak diproses.');

    expect($notification)->not->toBeNull()
        ->and($notification->getBody())->toBe('Tambahkan minimal satu mapping kelas sebelum mengeksekusi kenaikan kelas.')
        ->and($notification->getDuration())->toBe('persistent')
        ->and(AcademicYear::count())->toBe(1)
        ->and($sourceYear->fresh()->is_archived)->toBeFalse();
});
