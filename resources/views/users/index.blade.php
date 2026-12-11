@extends('layouts.app')

@section('content')
    <h3 class="page-title">Users</h3>

    <p>
        <a href="{{ route('users.create') }}" class="btn btn-success">Add new</a>
    </p>

    <div class="panel panel-default">
        <div class="panel-heading">
            List
        </div>

        <div class="panel-body">
            <table data-server-paginated="true" class="table table-bordered table-striped {{ count($users) > 0 ? 'datatable' : '' }} dt-select">
                <thead>
                    <tr>
                        <th style="text-align:center;"><input type="checkbox" id="select-all" /></th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>&nbsp;</th>
                    </tr>
                </thead>
                
                <tbody>
                    @if (count($users) > 0)
                        @foreach ($users as $user)
                            <tr data-entry-id="{{ $user->id }}">
                                <td></td>
                                <td>{{ $user->name }}</td>
                                <td>{{ $user->email }}</td>
                                <td>{{ $user->role?->title ?? '' }}</td>
                                <td><a href="{{ route('users.show',[$user->id]) }}" class="btn btn-xs btn-primary">View</a><a href="{{ route('users.edit',[$user->id]) }}" class="btn btn-xs btn-info">Edit</a><form method="POST" action="{{ route('users.destroy', $user->id) }}" style="display:inline-block" onsubmit="return confirm('Are you sure?')">@csrf @method('DELETE')
    <button type="submit" class="btn btn-xs btn-danger">Delete</button>
    </form></td>
                            </tr>
                        @endforeach
                    @else
                        <tr>
                            <td colspan="7">No entries in table</td>
                        </tr>
                    @endif
                </tbody>
            </table>
            {{ $users->appends(Request::except('page'))->links() }}
        </div>
    </div>
@stop

@section('javascript')
    <script>
        window.route_mass_crud_entries_destroy = '{{ route('users.mass_destroy') }}';
    </script>
@endsection