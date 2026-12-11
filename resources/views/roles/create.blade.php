@extends('layouts.app')

@section('content')
<h3 class="page-title">Roles</h3>
<form method="POST" action="{{ route('roles.store') }}">
    @csrf
<div class="panel panel-default"><div class="panel-heading">Create</div><div class="panel-body">
<div class="row"><div class="col-xs-12 form-group">
<label for="title" class="control-label">Title</label>
<input type="text" name="title" id="title" class="form-control" value="{{ old('title') }}">
@error('title')<p class="help-block">{{ $message }}</p>@enderror
</div></div>
</div></div>
<button type="submit" class="btn btn-danger">Save</button>
</form>
@endsection
