<?php

namespace Database\Seeders;

use Illuminate\Support\Facades\DB;
use RuntimeException;
use Illuminate\Database\Seeder;

class RoleSeed extends Seeder
{
    public function run()
    {
        $admin = \App\Role::withTrashed()->find(1);
        if ($admin && $admin->trashed()) {
            throw new RuntimeException('Restore the administrator role explicitly before seeding.');
        }
        if (!$admin) {
            \App\Role::unguarded(function () {
                \App\Role::create(['id' => 1, 'title' => 'Administrator (can create other users)']);
            });
        }
        \App\Role::firstOrCreate(['title' => 'Simple user']);
    }
}
