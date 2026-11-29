<?php

use App\Filament\Resources\Classes\Pages\ManageClasses;
use App\Models\Classes;
use App\Models\Phase;
use App\Models\Program;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    Role::findOrCreate('admin');
    Permission::findOrCreate('class.view');

    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $admin->givePermissionTo('class.view');

    $this->actingAs($admin);
});

it('dapat mengurutkan tabel kelas berdasarkan nama', function () {
    $classes = collect([
        Classes::factory()->create(['name' => 'Kelas 10 C']),
        Classes::factory()->create(['name' => 'Kelas 10 A']),
        Classes::factory()->create(['name' => 'Kelas 10 B']),
    ]);

    Livewire::test(ManageClasses::class)
        ->sortTable('name')
        ->assertCanSeeTableRecords($classes->sortBy('name'), inOrder: true)
        ->sortTable('name', 'desc')
        ->assertCanSeeTableRecords($classes->sortByDesc('name'), inOrder: true);
});

it('dapat mengurutkan tabel kelas berdasarkan program, fase, dan status', function () {
    $programA = Program::factory()->create(['name' => 'Paket A']);
    $programB = Program::factory()->create(['name' => 'Paket B']);
    $phaseA = Phase::factory()->create(['code' => 'A', 'name' => 'Fase A']);
    $phaseB = Phase::factory()->create(['code' => 'B', 'name' => 'Fase B']);

    $classes = collect([
        Classes::factory()->create([
            'name' => 'Kelas 10 A',
            'program_id' => $programB->id,
            'phase_id' => $phaseB->id,
            'status' => 'lulus',
        ]),
        Classes::factory()->create([
            'name' => 'Kelas 10 B',
            'program_id' => $programA->id,
            'phase_id' => $phaseA->id,
            'status' => 'aktif',
        ]),
        Classes::factory()->create([
            'name' => 'Kelas 10 C',
            'program_id' => $programA->id,
            'phase_id' => $phaseB->id,
            'status' => 'nonaktif',
        ]),
    ]);

    Livewire::test(ManageClasses::class)
        ->sortTable('program.name')
        ->assertCanSeeTableRecords($classes->sortBy(fn (Classes $class): string => $class->program->name), inOrder: true)
        ->sortTable('phase.name')
        ->assertCanSeeTableRecords($classes->sortBy(fn (Classes $class): string => $class->phase?->name ?? ''), inOrder: true)
        ->sortTable('status')
        ->assertCanSeeTableRecords($classes->sortBy('status'), inOrder: true);
});
