<?php

use App\Filament\Resources\Classes\Pages\ManageClassHomeroomTeachers;
use App\Models\Classes;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use ReflectionMethod;

uses(RefreshDatabase::class);

it('menyediakan pilihan pengguna pada form wali kelas tanpa relasi pada model kelas', function () {
    $user = User::factory()->create(['name' => 'Wali Uji']);

    $page = new ManageClassHomeroomTeachers;
    $page->class = Classes::factory()->create();

    $components = (new ReflectionMethod($page, 'teacherForm'))->invoke($page);

    $select = collect($components)->first(fn ($component): bool => $component->getName() === 'user_id');

    expect($select->getOptions())->toHaveKey($user->id, 'Wali Uji');
});
