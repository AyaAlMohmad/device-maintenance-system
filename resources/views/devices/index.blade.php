@extends('layouts.app')

@section('title', __('ui.nav.devices'))

@section('content')
  <div class="page-heading">
    <div>
      <h1>{{ __('ui.devices.title') }}</h1>
      <p class="subheading">{{ __('ui.devices.subtitle') }}</p>
    </div>
    @can('create', App\Models\Device::class)
      <a class="primary-btn" href="{{ route('devices.create') }}">＋ {{ __('ui.devices.create') }}</a>
    @endcan
  </div>

  <form method="GET" action="{{ route('devices.index') }}" class="toolbar filter-bar">
    <div class="search-box"><span>⌕</span><input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="{{ __('ui.devices.search') }}"></div>
    <select name="status">
      <option value="">{{ __('ui.fields.status') }}: {{ __('ui.common.all') }}</option>
      @foreach ($statuses as $value => $label)
        <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
      @endforeach
    </select>
    <select name="type">
      <option value="">{{ __('ui.fields.type') }}: {{ __('ui.common.all') }}</option>
      @foreach ($types as $value => $label)
        <option value="{{ $value }}" @selected(($filters['type'] ?? '') === $value)>{{ $label }}</option>
      @endforeach
    </select>
    <select name="department_id">
      <option value="">{{ __('ui.fields.department') }}: {{ __('ui.common.all') }}</option>
      @foreach ($departments as $department)
        <option value="{{ $department->id }}" @selected(($filters['department_id'] ?? '') == $department->id)>{{ $department->name }}</option>
      @endforeach
    </select>
    <select name="lab_id">
      <option value="">{{ __('ui.fields.lab') }}: {{ __('ui.common.all') }}</option>
      @foreach ($labs as $lab)
        <option value="{{ $lab->id }}" @selected(($filters['lab_id'] ?? '') == $lab->id)>{{ $lab->name }}</option>
      @endforeach
    </select>
    <button type="submit" class="primary-btn">{{ __('ui.actions.filter') }}</button>
    <a class="secondary-btn" href="{{ route('devices.index') }}">{{ __('ui.actions.reset') }}</a>
  </form>

  <article class="panel table-panel">
    @include('devices._table')
    {{ $devices->links('partials.pagination') }}
  </article>
@endsection
