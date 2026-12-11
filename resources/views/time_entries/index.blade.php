@extends('layouts.app')

@section('content')
    <h3 class="page-title">Time entries</h3>

    <p>
        <a href="{{ route('time_entries.create') }}" class="btn btn-success">Add new</a>
    </p>

    <div class="panel panel-default">
        <div class="panel-heading">
            List
        </div>

        <div class="panel-body">
            <table data-server-paginated="true" class="table table-bordered table-striped {{ count($time_entries) > 0 ? 'datatable' : '' }} dt-select">
                <thead>
                    <tr>
                        <th style="text-align:center;"><input type="checkbox" id="select-all" /></th>
                        <th>Project</th>
                        <th>Work type</th>
                        <th>Start time</th>
                        <th>End time</th>
                        <th>&nbsp;</th>
                    </tr>
                </thead>
                
                <tbody>
                    @if (count($time_entries) > 0)
                        @foreach ($time_entries as $time_entry)
                            <tr data-entry-id="{{ $time_entry->id }}">
                                <td></td>
                                <td>{{ $time_entry->project?->name ?? '' }}</td>
                                <td>{{ $time_entry->work_type?->name ?? '' }}</td>
                                <td>{{ $time_entry->start_time }}</td>
                                <td>{{ $time_entry->end_time }}</td>
                                <td><a href="{{ route('time_entries.show',[$time_entry->id]) }}" class="btn btn-xs btn-primary">View</a><a href="{{ route('time_entries.edit',[$time_entry->id]) }}" class="btn btn-xs btn-info">Edit</a><form method="POST" action="{{ route('time_entries.destroy', $time_entry->id) }}" style="display:inline-block" onsubmit="return confirm('Are you sure?')">@csrf @method('DELETE')
    <button type="submit" class="btn btn-xs btn-danger">Delete</button>
    </form></td>
                            </tr>
                        @endforeach
                    @else
                        <tr>
                            <td colspan="6">No entries in table</td>
                        </tr>
                    @endif
                </tbody>
            </table>
            {{ $time_entries->appends(Request::except('page'))->links() }}
        </div>
    </div>
@stop

@section('javascript')
    <script>
        window.route_mass_crud_entries_destroy = '{{ route('time_entries.mass_destroy') }}';
    </script>
@endsection