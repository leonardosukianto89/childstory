<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = app()->environment('production')
            ? env('ADMIN_BOOTSTRAP_EMAIL')
            : env('ADMIN_BOOTSTRAP_EMAIL', 'yuckzzzz89@gmail.com');

        $password = app()->environment('production')
            ? env('ADMIN_BOOTSTRAP_PASSWORD')
            : env('ADMIN_BOOTSTRAP_PASSWORD', 'admin123!');

        if (! $email || ! $password) {
            throw new RuntimeException(
                'ADMIN_BOOTSTRAP_EMAIL and ADMIN_BOOTSTRAP_PASSWORD are required in production.'
            );
        }

        User::updateOrCreate(
            ['email' => $email],
            [
                'name' => 'Administrator',
                'password' => Hash::make($password),
                'is_admin' => true,
            ],
        );
    }
}
