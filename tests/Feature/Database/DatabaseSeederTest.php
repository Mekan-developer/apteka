<?php

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Hash;

test('seeds a super admin who can sign in right away', function () {
    $this->seed(DatabaseSeeder::class);

    $superAdmin = User::query()->sole();

    expect($superAdmin->email)->toBe('admin@gmail.com')
        ->and($superAdmin->role)->toBe(UserRole::SuperAdmin)
        ->and($superAdmin->is_active)->toBeTrue()
        ->and($superAdmin->email_verified_at)->not->toBeNull()
        ->and(Hash::check('password', $superAdmin->password))->toBeTrue();
});

test('does not duplicate the super admin when seeded again', function () {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    expect(User::query()->count())->toBe(1);
});
