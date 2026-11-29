<?php

use App\Filament\Resources\Learners\LearnerResource;
use App\Models\Learner;
use Filament\Schemas\Schema;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('menyusun aturan validasi unik NIS tanpa metode yang tidak tersedia', function () {
    $schema = LearnerResource::form(Schema::make()->model(Learner::class));

    $component = collect($schema->getComponents())
        ->first(fn ($component): bool => $component->getName() === 'nis');

    expect($component->getValidationRules())->toContain('nullable');
});
