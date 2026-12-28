@extends('layouts.app')

@section('title', __('ui.faults.number', ['id' => $fault->id]))

@section('content')
  <div class="page-heading">
    <div>
      <h1>{{ __('ui.faults.number', ['id' => $fault->id]) }}</h1>
      <p class="subheading">{{ $fault->device->name }} · {{ $fault->device->lab->name }}</p>
    </div>
    <div class="actions">
      @can('view', $fault->device)
        @can('create', App\Models\Maintenance::class)
          <a class="primary-btn" href="{{ route('maintenances.create', ['device_id' => $fault->device_id, 'fault_id' => $fault->id]) }}">{{ __('ui.faults.schedule_corrective') }}</a>
        @endcan
      @endcan
      @can('update', $fault)
        <a class="secondary-btn" href="{{ route('faults.edit', $fault) }}">{{ __('ui.actions.edit') }}</a>
      @endcan
      @can('delete', $fault)
        <x-delete-button :action="route('faults.destroy', $fault)" />
      @endcan
    </div>
  </div>

  <article class="panel">
    <div class="panel-heading">
      <h2>{{ __('ui.common.details') }}</h2>
      <x-badge :value="$fault->status" />
    </div>
    <dl class="details">
      <div><dt>{{ __('ui.fields.device') }}</dt><dd><x-device-link :device="$fault->device" /></dd></div>
      <div><dt>{{ __('ui.fields.report_type') }}</dt><dd><x-badge :value="$fault->report_type" /></dd></div>
      <div><dt>{{ __('ui.fields.fault_type') }}</dt><dd>{{ $fault->faultType->name }}</dd></div>
      <div><dt>{{ __('ui.fields.severity') }}</dt><dd><x-badge :value="$fault->severity" /></dd></div>
      <div><dt>{{ __('ui.fields.reporter') }}</dt><dd>{{ $fault->reporter?->name ?? __('ui.common.none') }}</dd></div>
      <div><dt>{{ __('ui.fields.technician') }}</dt><dd>{{ $fault->technician?->name ?? __('ui.common.unassigned') }}</dd></div>
      <div><dt>{{ __('ui.fields.occurred_at') }}</dt><dd><x-datetime :value="$fault->occurred_at ?? $fault->created_at" /></dd></div>
      <div><dt>{{ __('ui.fields.reported_at') }}</dt><dd><x-datetime :value="$fault->created_at" /></dd></div>
      <div><dt>{{ __('ui.fields.resolved_at') }}</dt><dd><x-datetime :value="$fault->resolved_at" /></dd></div>
    </dl>
    <p class="text-block">{{ $fault->description }}</p>
    @if ($fault->resolution_notes)
      <p class="text-block"><b>{{ __('ui.fields.resolution_notes') }}:</b> {{ $fault->resolution_notes }}</p>
    @endif
  </article>

  <article class="panel">
    <div class="panel-heading">
      <h2>{{ __('ui.faults.linked_maintenances') }}</h2>
    </div>
    <ul class="plain-list">
      @forelse ($maintenances as $maintenance)
        <li>
          <a href="{{ route('maintenances.show', $maintenance) }}">{{ $maintenance->title }}</a>
          <x-badge :value="$maintenance->status" />
          {{ $maintenance->scheduled_date->toDateString() }}
        </li>
      @empty
        <li class="note">{{ __('ui.common.empty') }}</li>
      @endforelse
    </ul>
  </article>

  @can('updateStatus', $fault)
    <article class="panel">
      <div class="panel-heading">
        <h2>{{ __('ui.faults.update_status') }}</h2>
      </div>
      <form method="POST" action="{{ route('faults.status.update', $fault) }}">
        @csrf
        @method('PATCH')
        <div class="form-grid">
          <label>{{ __('ui.fields.status') }}
            <select name="status" required>
              @foreach ($statuses as $value => $label)
                <option value="{{ $value }}" @selected(old('status', $fault->status->value) === $value)>{{ $label }}</option>
              @endforeach
            </select>
            <x-field-error field="status" />
          </label>
          <label class="full-field">{{ __('ui.fields.resolution_notes') }}
            <textarea name="resolution_notes" rows="3" maxlength="2000">{{ old('resolution_notes', $fault->resolution_notes) }}</textarea>
            <x-field-error field="resolution_notes" />
          </label>
        </div>
        <div class="modal-actions"><button type="submit" class="primary-btn">{{ __('ui.actions.save') }}</button></div>
      </form>
    </article>
  @endcan

  @can('assign', $fault)
    <article class="panel">
      <div class="panel-heading">
        <h2>{{ __('ui.faults.assignment') }}</h2>
      </div>
      <form method="POST" action="{{ route('faults.assignment.update', $fault) }}">
        @csrf
        @method('PATCH')
        <div class="form-grid">
          <label>{{ __('ui.fields.technician') }}
            <select name="assigned_to">
              <option value="">{{ __('ui.common.unassigned') }}</option>
              @if ($fault->technician && ! $technicians->contains($fault->assigned_to))
                <option selected disabled>{{ $fault->technician->name }}</option>
              @endif
              @foreach ($technicians as $technician)
                <option value="{{ $technician->id }}" @selected(old('assigned_to', $fault->assigned_to) == $technician->id)>{{ $technician->name }}</option>
              @endforeach
            </select>
            <x-field-error field="assigned_to" />
          </label>
        </div>
        <div class="modal-actions"><button type="submit" class="primary-btn">{{ __('ui.actions.save') }}</button></div>
      </form>
    </article>
  @endcan

  @include('partials.comments', ['commentable' => $fault, 'comments' => $fault->comments, 'action' => route('faults.comments.store', $fault)])
@endsection
