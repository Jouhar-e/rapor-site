<?php

use App\Filament\Pages\CetakRapot;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

beforeEach(function () {
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    Permission::findOrCreate('report.view');
    Permission::findOrCreate('learner-report.view');
});

it('memberi tutor akses cetak rapot lewat permission learner-report.view', function () {
    $role = Role::findOrCreate('tutor');
    $role->givePermissionTo('learner-report.view');

    $user = User::factory()->create();
    $user->assignRole($role);

    $this->actingAs($user);

    expect(CetakRapot::canAccess())->toBeTrue();
});

it('tetap menolak tutor tanpa permission cetak rapot', function () {
    $user = User::factory()->create();
    $user->assignRole(Role::findOrCreate('tutor'));

    $this->actingAs($user);

    expect(CetakRapot::canAccess())->toBeFalse();
});

it('memberi admin akses cetak rapot lewat report.view', function () {
    $user = User::factory()->create();
    $user->assignRole(Role::findOrCreate('admin'));
    $user->givePermissionTo('report.view');

    $this->actingAs($user);

    expect(CetakRapot::canAccess())->toBeTrue();
});

it('memberikan learner-report.view kepada role tutor dari seeder', function () {
    Role::findOrCreate('admin');
    Role::findOrCreate('tutor');

    $this->seed(PermissionSeeder::class);

    expect(Role::findByName('tutor')->hasPermissionTo('learner-report.view'))->toBeTrue();
});
