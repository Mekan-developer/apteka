<?php

namespace Database\Seeders;

use App\Actions\Admins\CreateAdminAction;
use App\Enums\UserRole;
use App\Repositories\UserRepository;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     *
     * Factories are not used: Faker is a dev dependency and is missing from the prod image.
     * Running it again does nothing once the super admin exists.
     */
    public function run(UserRepository $users, CreateAdminAction $createAdmin): void
    {
        if ($users->existsWithEmail('admin@gmail.com')) {
            return;
        }

        $createAdmin->handle([
            'name' => 'Admin',
            'email' => 'admin@gmail.com',
            'password' => 'password',
        ], UserRole::SuperAdmin);
    }
}
