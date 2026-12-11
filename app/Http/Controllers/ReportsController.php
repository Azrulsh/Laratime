<?php
namespace App\Http\Controllers;

use App\TimeEntry;
use Carbon\Carbon;
use App\Http\Requests\ReportRequest;

class ReportsController extends Controller
{
    public function index(ReportRequest $r)
    {
        $from = Carbon::createFromFormat('!'.config('app.date_format'), $r->query('from', date(config('app.date_format'))))->startOfDay();
        $to   = Carbon::createFromFormat('!'.config('app.date_format'), $r->query('to', date(config('app.date_format'))))->endOfDay();

        $projects = TimeEntry::visibleTo(\Auth::user())->with('project')
            ->whereBetween('start_time', [$from, $to])
            ->get()
        ;

        $work_types = TimeEntry::visibleTo(\Auth::user())->with('work_type')
            ->whereBetween('start_time', [$from, $to])
            ->get()
        ;

        $projects_time = [];
        foreach ($projects as $project) {
            $begin = Carbon::parse($project->start_time, config('app.timezone'));
            $end   = Carbon::parse($project->end_time, config('app.timezone'));
            if (!isset($projects_time[$project->project->id])) {
                $projects_time[$project->project->id] = [
                    'name' => $project->project->name,
                    'time' => $begin->diffInSeconds($end),
                ];
            } else {
                $projects_time[$project->project->id]['time'] += $begin->diffInSeconds($end);
            }
        }

        $work_type_time = [];
        foreach ($work_types as $work_type) {
            $begin = Carbon::parse($work_type->start_time, config('app.timezone'));
            $end   = Carbon::parse($work_type->end_time, config('app.timezone'));
            $diff  = $begin->diffInSeconds($end);
            if (!isset($work_type_time[$work_type->work_type->id])) {
                $work_type_time[$work_type->work_type->id] = [
                    'name' => $work_type->work_type->name,
                    'time' => $begin->diffInSeconds($end),
                ];
            } else {
                $work_type_time[$work_type->work_type->id]['time'] += $begin->diffInSeconds($end);
            }
        }

        return view('reports.index', compact(
            'projects_time',
            'work_type_time'
        ));
    }
}
