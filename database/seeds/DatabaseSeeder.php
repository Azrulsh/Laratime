<?php

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run()
    {
        DB::transaction(function () {
            $this->call(RoleSeed::class);
            $this->call(UserSeed::class);
            $this->call(ProjectSeed::class);
            $this->call(WorkTypeSeed::class);
            $this->call(TimeEntrySeed::class);
        });
    }
}
