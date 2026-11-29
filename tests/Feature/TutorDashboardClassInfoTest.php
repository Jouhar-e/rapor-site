<?php

use App\Filament\Widgets\WelcomeWidget;
use App\Models\Classes;
use App\Models\HomeroomTeacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use ReflectionMethod;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

it('menampilkan daftar kelas yang diampu pada widget sambutan tutor', function () {
    Role::findOrCreate('tutor');

    $tutor = User::factory()->create();
    $tutor->assignRole('tutor');

    $classA = Classes::factory()->create(['name' => 'Kelas 10 A']);
    $classC = Classes::factory()->create(['name' => 'Kelas 10 C']);

    HomeroomTeacher::factory()->create([
        'user_id' => $tutor->id,
        'class_id' => $classA->id,
    ]);
    HomeroomTeacher::factory()->create([
        'user_id' => $tutor->id,
        'class_id' => $classC->id,
    ]);

    $this->actingAs($tutor);

    $getViewData = new ReflectionMethod(WelcomeWidget::class, 'getViewData');
    $data = $getViewData->invoke(app(WelcomeWidget::class));

    expect($data['homeroomClasses'])->toContain('Kelas 10 A')
        ->and($data['homeroomClasses'])->toContain('Kelas 10 C');
});

it('tidak menampilkan daftar kelas untuk admin', function () {
    Role::findOrCreate('admin');

    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $this->actingAs($admin);

    $getViewData = new ReflectionMethod(WelcomeWidget::class, 'getViewData');
    $data = $getViewData->invoke(app(WelcomeWidget::class));

    expect($data['homeroomClasses'])->toBe([]);
});
