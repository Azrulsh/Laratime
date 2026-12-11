@extends('layouts.app')

@section('content')
<h3 class="page-title">Users</h3>
<form method="POST" action="{{ route('users.update', $user->id) }}">
    @csrf
    @method('PUT')
<div class="panel panel-default"><div class="panel-heading">Edit</div><div class="panel-body">
<div class="row"><div class="col-xs-12 form-group">
<label for="name" class="control-label">Name</label>
<input type="text" name="name" id="name" class="form-control" value="{{ old('name', $user->name) }}">
@error('name')<p class="help-block">{{ $message }}</p>@enderror
</div></div>
<div class="row"><div class="col-xs-12 form-group">
<label for="email" class="control-label">Email</label>
<input type="email" name="email" id="email" class="form-control" value="{{ old('email', $user->email) }}">
@error('email')<p class="help-block">{{ $message }}</p>@enderror
</div></div>
<div class="row"><div class="col-xs-12 form-group">
<label for="password" class="control-label">Password</label>
<input type="password" name="password" id="password" class="form-control">
@error('password')<p class="help-block">{{ $message }}</p>@enderror
</div></div>
<div class="row"><div class="col-xs-12 form-group">
<label for="role_id" class="control-label">Role</label>
<select name="role_id" id="role_id" class="form-control">
@foreach($roles as $id => $label)
<option value="{{ $id }}" @selected((string) old('role_id', $user->role_id) === (string) $id)>{{ $label }}</option>
@endforeach
</select>
@error('role_id')<p class="help-block">{{ $message }}</p>@enderror
</div></div>
</div></div>
<button type="submit" class="btn btn-danger">Update</button>
</form>
@endsection
