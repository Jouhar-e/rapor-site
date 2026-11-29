<?php

use App\Filament\Resources\LearnerExtracurriculars\Pages\ManageLearnerExtracurricularPivot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use ReflectionMethod;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

it('menyusun query rekap ekstrakurikuler yang valid tanpa data ekstrakurikuler', function () {
    $user = User::factory()->create();
    $user->assignRole(Role::findOrCreate('admin'));

    $this->actingAs($user);

    $query = (new ReflectionMethod(ManageLearnerExtracurricularPivot::class, 'getTableQuery'))
        ->invoke(new ManageLearnerExtracurricularPivot);

    expect($query->toSql())->not->toContain('semester, from')
        ->and($query->count())->toBe(0);
});
