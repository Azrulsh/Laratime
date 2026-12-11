<?php

namespace Database\Seeders;

use Illuminate\Support\Facades\DB;
use RuntimeException;
use Illuminate\Database\Seeder;
use Carbon\Carbon;

class TimeEntrySeed extends Seeder
{
    public function run()
    {
        $owner = \App\User::where('email', env('SEED_ADMIN_EMAIL', 'admin@admin.com'))->firstOrFail();
        $project = \App\Project::where('name', 'QuickAdminPanel')->where('user_id', $owner->id)->firstOrFail();
        $samples = [
            ['New features', '2016-11-01 08:00:00', '2016-11-01 11:30:00'],
            ['Support', '2016-11-01 01:14:00', '2016-11-01 01:50:00'],
        ];
        foreach ($samples as $sample) {
            list($type, $start, $end) = $sample;
            $workType = \App\WorkType::where('name', $type)->firstOrFail();
            $attributes = ['user_id' => $owner->id, 'project_id' => $project->id, 'work_type_id' => $workType->id];
            if (\App\TimeEntry::where($attributes)->where('start_time', $start)->where('end_time', $end)->exists()) {
                continue;
            }
            $entry = new \App\TimeEntry([
                'project_id' => $project->id,
                'work_type_id' => $workType->id,
                'start_time' => Carbon::parse($start)->format(config('app.date_format').' H:i:s'),
                'end_time' => Carbon::parse($end)->format(config('app.date_format').' H:i:s'),
            ]);
            $entry->user_id = $owner->id;
            $entry->save();
        }
    }
}
