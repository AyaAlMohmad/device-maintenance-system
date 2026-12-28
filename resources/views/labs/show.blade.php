@extends('layouts.app')

@section('title', $lab->name)

@section('content')
  <div class="page-heading">
    <h1>{{ $lab->name }}</h1>
    <div class="actions">
      @can('update', $lab)
        <a class="secondary-btn" href="{{ route('labs.edit', $lab) }}">{{ __('ui.actions.edit') }}</a>
      @endcan
      @can('delete', $lab)
        <x-delete-button :action="route('labs.destroy', $lab)" />
      @endcan
    </div>
  </div>

  <article class="panel">
    <dl class="details">
      <div><dt>{{ __('ui.fields.department') }}</dt><dd>{{ $lab->department?->name ?? __('ui.common.none') }}</dd></div>
      <div><dt>{{ __('ui.fields.location') }}</dt><dd>{{ $lab->location ?? __('ui.common.none') }}</dd></div>
      <div><dt>{{ __('ui.fields.supervisor') }}</dt><dd>{{ $lab->supervisor?->name ?? __('ui.common.none') }}</dd></div>
      <div><dt>{{ __('ui.fields.description') }}</dt><dd>{{ $lab->description ?? __('ui.common.none') }}</dd></div>
    </dl>
  </article>

  <article class="panel">
    <div class="panel-heading">
      <h2>{{ __('ui.fields.technicians') }}</h2>
      @can('update', $lab)
        <a class="secondary-btn" href="{{ route('labs.edit', $lab) }}">{{ __('ui.labs.assign_technicians') }}</a>
      @endcan
    </div>
    <ul class="plain-list">
      @forelse ($technicians as $technician)
        <li>
          @can('update', $technician)
            <a href="{{ route('users.edit', $technician) }}">{{ $technician->name }}</a>
          @else
            {{ $technician->name }}
          @endcan
        </li>
      @empty
        <li class="note">{{ __('ui.common.empty') }}</li>
      @endforelse
    </ul>
  </article>

  <article class="panel table-panel">
    <div class="panel-heading">
      <h2>{{ __('ui.labs.devices') }}</h2>
    </div>
    @include('devices._table')
    {{ $devices->links('partials.pagination') }}
  </article>
@endsection
