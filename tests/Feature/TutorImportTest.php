<?php

use App\Models\Tutor;
use App\Models\User;
use App\Services\ImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    Role::findOrCreate('admin');
    Role::findOrCreate('tutor');
});

it('mengimport tutor tanpa NIP', function () {
    $result = app(ImportService::class)->importTutors([[
        'name' => 'Tutor Tanpa NIP',
        'email' => 'tanpanip@example.com',
        'gender' => 'P',
        'password' => 'password123',
    ]]);

    $tutor = Tutor::where('email', 'tanpanip@example.com')->first();

    expect($result->errors)->toBe([])
        ->and($result->imported)->toBe(1)
        ->and($tutor)->not->toBeNull()
        ->and($tutor->nip)->toBeNull()
        ->and($tutor->user->hasRole('tutor'))->toBeTrue();
});

it('tidak menghapus NIP tutor yang sudah ada saat diimpor tanpa NIP', function () {
    $user = User::factory()->create(['email' => 'nipelama@example.com']);
    $tutor = Tutor::factory()->create([
        'user_id' => $user->id,
        'email' => 'nipelama@example.com',
        'nip' => 'NIP-LAMA',
    ]);

    $result = app(ImportService::class)->importTutors([[
        'name' => 'Nama Baru',
        'email' => 'nipelama@example.com',
        'nip' => '',
    ]]);

    expect($result->errors)->toBe([])
        ->and($result->updated)->toBe(1)
        ->and($tutor->fresh()->nip)->toBe('NIP-LAMA')
        ->and($tutor->fresh()->name)->toBe('Nama Baru');
});

it('menyimpan NIP kosong sebagai null saat membuat tutor baru', function () {
    app(ImportService::class)->importTutors([[
        'name' => 'Tutor NIP Kosong',
        'email' => 'nipkosong@example.com',
        'nip' => '',
    ]]);

    expect(Tutor::where('email', 'nipkosong@example.com')->value('nip'))->toBeNull();
});
