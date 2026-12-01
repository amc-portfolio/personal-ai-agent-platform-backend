<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class LocalUserSeeder extends Seeder
{
    /**
     * Creates (or updates) the single local-only account.
     *
     * Credentials come from .env: LOCAL_USER_EMAIL / LOCAL_USER_PASSWORD.
     * This is the Phase 1 account-setup decision: local dev uses a seeded
     * account; the API never ships a public registration route.
     */
    public function run(): void
    {
        $email = (string) env('LOCAL_USER_EMAIL', 'local@localhost');
        $password = (string) env('LOCAL_USER_PASSWORD', '');

        if ($email === '' || $password === '') {
            throw new \RuntimeException(
                'LOCAL_USER_EMAIL and LOCAL_USER_PASSWORD must be set in .env before seeding.'
            );
        }

        User::updateOrCreate(
            ['email' => $email],
            [
                'name' => 'Local User',
                'password' => Hash::make($password),
            ]
        );
    }
}
