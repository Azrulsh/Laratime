@extends('layouts.app')

@section('content')
<h3 class="page-title">Work types</h3>
<form method="POST" action="{{ route('work_types.update', $work_type->id) }}">
    @csrf
    @method('PUT')
<div class="panel panel-default"><div class="panel-heading">Edit</div><div class="panel-body">
<div class="row"><div class="col-xs-12 form-group">
<label for="name" class="control-label">Name</label>
<input type="text" name="name" id="name" class="form-control" value="{{ old('name', $work_type->name) }}">
@error('name')<p class="help-block">{{ $message }}</p>@enderror
</div></div>
</div></div>
<button type="submit" class="btn btn-danger">Update</button>
</form>
@endsection
