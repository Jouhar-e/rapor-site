<?php

use App\Models\Learner;
use App\Models\Tutor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

beforeEach(function () {
    $permission = Permission::findOrCreate('report.view');

    $this->admin = User::factory()->create();
    $this->admin->givePermissionTo($permission);
});

it('menampilkan status dan jenis kelamin tutor yang sebenarnya pada laporan', function () {
    Tutor::factory()->create([
        'name' => 'Tutor Uji Laporan',
        'gender' => 'L',
        'is_active' => true,
    ]);

    $this->actingAs($this->admin)
        ->get(route('filament.admin.pages.report-tutors'))
        ->assertSuccessful()
        ->assertSee('Tutor Uji Laporan')
        ->assertSee('Laki-laki')
        ->assertSee('Aktif');
});

it('menampilkan status siswa pada laporan peserta didik', function () {
    Learner::factory()->create([
        'name' => 'Siswa Uji Laporan',
        'status' => 'aktif',
    ]);

    $this->actingAs($this->admin)
        ->get(route('filament.admin.pages.report-learners'))
        ->assertSuccessful()
        ->assertSee('Siswa Uji Laporan')
        ->assertSee('Aktif');
});
