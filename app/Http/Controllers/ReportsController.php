<?php

namespace App\Http\Controllers;

use App\TimeEntry;
use Carbon\Carbon;
use App\Http\Requests\ReportRequest;

class ReportsController extends Controller
{
    public function index(ReportRequest $request)
    {
        $format = '!'.config('app.date_format');
        $from = Carbon::createFromFormat($format, $request->query('from', date(config('app.date_format'))))->startOfDay();
        $to = Carbon::createFromFormat($format, $request->query('to', date(config('app.date_format'))))->endOfDay();
        $entries = TimeEntry::visibleTo($request->user())->with(['project', 'work_type'])
            ->where('start_time', '<', $to->copy()->addSecond())
            ->where('end_time', '>', $from)->get();

        $projects_time = [];
        $work_type_time = [];
        foreach ($entries as $entry) {
            $start = $entry->getRawOriginal('start_time');
            $end = $entry->getRawOriginal('end_time');
            if (!$start || !$end || substr($start, 0, 4) === '0000' || substr($end, 0, 4) === '0000') {
                continue;
            }
            try {
                $begin = Carbon::createFromFormat('Y-m-d H:i:s', $start, config('app.timezone'));
                $finish = Carbon::createFromFormat('Y-m-d H:i:s', $end, config('app.timezone'));
            } catch (\InvalidArgumentException $exception) {
                continue;
            }
            $seconds = \App\Support\ReportInterval::seconds($begin, $finish, $from, $to->copy()->addSecond());
            if ($seconds <= 0) {
                continue;
            }
            $this->addTime($projects_time, $entry->project, 'Unassigned project', $seconds);
            $this->addTime($work_type_time, $entry->work_type, 'Unassigned work type', $seconds);
        }

        return view('reports.index', compact('projects_time', 'work_type_time'));
    }

    private function addTime(array &$groups, $relation, $fallback, $seconds)
    {
        $key = $relation ? $relation->id : 'unassigned';
        if (!isset($groups[$key])) {
            $groups[$key] = ['name' => $relation ? $relation->name : $fallback, 'time' => 0];
        }
        $groups[$key]['time'] += $seconds;
    }
}
