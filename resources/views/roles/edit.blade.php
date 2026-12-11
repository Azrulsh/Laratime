@extends('layouts.app')

@section('content')
<h3 class="page-title">Roles</h3>
<form method="POST" action="{{ route('roles.update', $role->id) }}">
    @csrf
    @method('PUT')
<div class="panel panel-default"><div class="panel-heading">Edit</div><div class="panel-body">
<div class="row"><div class="col-xs-12 form-group">
<label for="title" class="control-label">Title</label>
<input type="text" name="title" id="title" class="form-control" value="{{ old('title', $role->title) }}">
@error('title')<p class="help-block">{{ $message }}</p>@enderror
</div></div>
</div></div>
<button type="submit" class="btn btn-danger">Update</button>
</form>
@endsection
