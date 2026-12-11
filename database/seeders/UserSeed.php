<?php

namespace Database\Seeders;

use Illuminate\Support\Facades\DB;
use RuntimeException;
use Illuminate\Database\Seeder;

class UserSeed extends Seeder
{
    public function run()
    {
        $email = env('SEED_ADMIN_EMAIL', 'admin@admin.com');
        $existing = \App\User::withTrashed()->where('email', $email)->first();
        if ($existing) {
            if ($existing->trashed() || (int) $existing->role_id !== 1) {
                throw new RuntimeException('The seed administrator email belongs to a deleted or non-admin account. Choose another email.');
            }
            return;
        }
        \App\User::create([
            'name' => 'Admin',
            'email' => $email,
            'password' => env('SEED_ADMIN_PASSWORD', 'password'),
            'role_id' => 1,
        ]);
    }
}
