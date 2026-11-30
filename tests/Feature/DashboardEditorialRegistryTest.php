<?php

use App\Filament\Widgets\PopulationStripWidget;
use App\Filament\Widgets\WelcomeWidget;
use App\Models\Learner;
use App\Models\Tutor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use ReflectionMethod;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function widgetViewData(string $widgetClass): array
{
    $method = new ReflectionMethod($widgetClass, 'getViewData');

    return $method->invoke(app($widgetClass));
}

it('menyusun empat angka populasi untuk strip dashboard admin', function () {
    Learner::factory()->count(3)->create(['status' => 'aktif']);
    Learner::factory()->create(['status' => 'alumni']);
    Tutor::factory()->count(2)->create();

    $population = widgetViewData(PopulationStripWidget::class)['population'];

    expect($population)->toHaveCount(4)
        ->and($population[0])->toMatchArray(['label' => 'Warga Belajar', 'value' => '4'])
        ->and($population[1])->toMatchArray(['label' => 'Aktif', 'value' => '3'])
        ->and($population[2])->toMatchArray(['label' => 'Tutor', 'value' => '2'])
        ->and($population[3])->toMatchArray(['label' => 'Alumni', 'value' => '1']);
});

it('membatasi strip populasi dan menyiapkan tautan masthead sesuai akses', function () {
    $adminRole = Role::findOrCreate('admin');
    $tutorRole = Role::findOrCreate('tutor');

    Permission::findOrCreate('grade.view');
    Permission::findOrCreate('report.view');
    Permission::findOrCreate('learner-report.view');

    $admin = User::factory()->create();
    $admin->assignRole($adminRole);
    $admin->givePermissionTo(['grade.view', 'report.view']);

    $tutor = User::factory()->create();
    $tutor->assignRole($tutorRole);

    $this->actingAs($admin);

    expect(PopulationStripWidget::canView())->toBeTrue();

    $masthead = widgetViewData(WelcomeWidget::class);

    expect($masthead['canViewGrades'])->toBeTrue()
        ->and($masthead['canPrintReport'])->toBeTrue();

    $this->actingAs($tutor);

    expect(PopulationStripWidget::canView())->toBeFalse();

    $tutorMasthead = widgetViewData(WelcomeWidget::class);

    expect($tutorMasthead['canViewGrades'])->toBeFalse()
        ->and($tutorMasthead['canPrintReport'])->toBeFalse();
});
