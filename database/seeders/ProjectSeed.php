<?php

namespace Database\Seeders;

use Illuminate\Support\Facades\DB;
use RuntimeException;
use Illuminate\Database\Seeder;

class ProjectSeed extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $items = [
            ['name' => 'QuickAdminPanel'],
            ['name' => 'Project #1'],
            ['name' => 'Project #2'],
            ['name' => 'Laravel package #1'],
            ['name' => 'Freelance'],

        ];

        foreach ($items as $item) {
            \App\Project::unguarded(function () use ($item) {
                $item['user_id'] = \App\User::where('email', env('SEED_ADMIN_EMAIL', 'admin@admin.com'))->firstOrFail()->id;
                \App\Project::firstOrCreate($item);
            });
        }
    }
}
