@extends('layouts.app')

@section('content')
<h3 class="page-title">Time entries</h3>
<form method="POST" action="{{ route('time_entries.update', $time_entry->id) }}">
    @csrf
    @method('PUT')
<div class="panel panel-default"><div class="panel-heading">Edit</div><div class="panel-body">
<div class="row"><div class="col-xs-12 form-group">
<label for="project_id" class="control-label">Project</label>
<select name="project_id" id="project_id" class="form-control">
@foreach($projects as $id => $label)
<option value="{{ $id }}" @selected((string) old('project_id', $time_entry->project_id) === (string) $id)>{{ $label }}</option>
@endforeach
</select>
@error('project_id')<p class="help-block">{{ $message }}</p>@enderror
</div></div>
<div class="row"><div class="col-xs-12 form-group">
<label for="work_type_id" class="control-label">Work type</label>
<select name="work_type_id" id="work_type_id" class="form-control">
@foreach($work_types as $id => $label)
<option value="{{ $id }}" @selected((string) old('work_type_id', $time_entry->work_type_id) === (string) $id)>{{ $label }}</option>
@endforeach
</select>
@error('work_type_id')<p class="help-block">{{ $message }}</p>@enderror
</div></div>
<div class="row"><div class="col-xs-12 form-group">
<label for="start_time" class="control-label">Start time</label>
<input type="text" name="start_time" id="start_time" class="form-control datetime" value="{{ old('start_time', $time_entry->start_time) }}">
@error('start_time')<p class="help-block">{{ $message }}</p>@enderror
</div></div>
<div class="row"><div class="col-xs-12 form-group">
<label for="end_time" class="control-label">End time</label>
<input type="text" name="end_time" id="end_time" class="form-control datetime" value="{{ old('end_time', $time_entry->end_time) }}">
@error('end_time')<p class="help-block">{{ $message }}</p>@enderror
</div></div>
</div></div>
<button type="submit" class="btn btn-danger">Update</button>
</form>
@endsection

@section('javascript')
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-ui-timepicker-addon/1.4.5/jquery-ui-timepicker-addon.min.js"></script>
<script>
$('.datetime').datetimepicker({dateFormat: @json(config('app.date_format_js')), timeFormat: 'HH:mm:ss'});
</script>
@endsection