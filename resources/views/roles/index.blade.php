@extends('layouts.app')

@section('content')
    <h3 class="page-title">Roles</h3>

    <p>
        <a href="{{ route('roles.create') }}" class="btn btn-success">Add new</a>
    </p>

    <div class="panel panel-default">
        <div class="panel-heading">
            List
        </div>

        <div class="panel-body">
            <table data-server-paginated="true" class="table table-bordered table-striped {{ count($roles) > 0 ? 'datatable' : '' }} dt-select">
                <thead>
                    <tr>
                        <th style="text-align:center;"><input type="checkbox" id="select-all" /></th>
                        <th>Title</th>
                        <th>&nbsp;</th>
                    </tr>
                </thead>
                
                <tbody>
                    @if (count($roles) > 0)
                        @foreach ($roles as $role)
                            <tr data-entry-id="{{ $role->id }}">
                                <td></td>
                                <td>{{ $role->title }}</td>
                                <td><a href="{{ route('roles.show',[$role->id]) }}" class="btn btn-xs btn-primary">View</a><a href="{{ route('roles.edit',[$role->id]) }}" class="btn btn-xs btn-info">Edit</a><form method="POST" action="{{ route('roles.destroy', $role->id) }}" style="display:inline-block" onsubmit="return confirm('Are you sure?')">@csrf @method('DELETE')
    <button type="submit" class="btn btn-xs btn-danger">Delete</button>
    </form></td>
                            </tr>
                        @endforeach
                    @else
                        <tr>
                            <td colspan="3">No entries in table</td>
                        </tr>
                    @endif
                </tbody>
            </table>
            {{ $roles->appends(Request::except('page'))->links() }}
        </div>
    </div>
@stop

@section('javascript')
    <script>
        window.route_mass_crud_entries_destroy = '{{ route('roles.mass_destroy') }}';
    </script>
@endsection