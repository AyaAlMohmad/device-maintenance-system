@extends('layouts.app')

@section('title', $maintenance->title)

@section('content')
  <div class="page-heading">
    <div>
      <h1>{{ $maintenance->title }}</h1>
      <p class="subheading">{{ $maintenance->device->name }} · {{ $maintenance->device->lab->name }}</p>
    </div>
    <div class="actions">
      @can('start', $maintenance)
        <form method="POST" action="{{ route('maintenances.start', $maintenance) }}" class="inline-form">
          @csrf
          @method('PATCH')
          <button type="submit" class="primary-btn">{{ __('ui.maintenances.start') }}</button>
        </form>
      @endcan
      @can('update', $maintenance)
        <a class="secondary-btn" href="{{ route('maintenances.edit', $maintenance) }}">{{ __('ui.actions.edit') }}</a>
      @endcan
      @can('delete', $maintenance)
        <x-delete-button :action="route('maintenances.destroy', $maintenance)" />
      @endcan
    </div>
  </div>

  <article class="panel">
    <div class="panel-heading">
      <h2>{{ __('ui.common.details') }}</h2>
      <div class="actions">
        <x-badge :value="$maintenance->status" />
        @if ($maintenance->isOverdue())
          <span class="badge danger">{{ __('ui.maintenances.overdue') }}</span>
        @endif
      </div>
    </div>
    <dl class="details">
      <div><dt>{{ __('ui.fields.device') }}</dt><dd><x-device-link :device="$maintenance->device" /></dd></div>
      <div><dt>{{ __('ui.fields.type') }}</dt><dd>{{ $maintenance->type->label() }}</dd></div>
      @if ($maintenance->fault)
        <div><dt>{{ __('ui.fields.fault') }}</dt><dd>
          @can('view', $maintenance->fault)
            <a href="{{ route('faults.show', $maintenance->fault) }}">{{ __('ui.faults.number', ['id' => $maintenance->fault_id]) }}</a>
          @else
            {{ __('ui.faults.number', ['id' => $maintenance->fault_id]) }}
          @endcan
        </dd></div>
      @endif
      <div><dt>{{ __('ui.fields.technician') }}</dt><dd>{{ $maintenance->technician?->name ?? __('ui.common.unassigned') }}</dd></div>
      <div><dt>{{ __('ui.fields.scheduled_date') }}</dt><dd>{{ $maintenance->scheduled_date->toDateString() }}</dd></div>
      <div><dt>{{ __('ui.fields.interval_days') }}</dt><dd>{{ $maintenance->interval_days ? __('ui.maintenances.every_days', ['days' => $maintenance->interval_days]) : __('ui.common.none') }}</dd></div>
      <div><dt>{{ __('ui.fields.completed_at') }}</dt><dd><x-datetime :value="$maintenance->completed_at" /></dd></div>
      @if ($maintenance->category)
        <div><dt>{{ __('ui.fields.category') }}</dt><dd>{{ $maintenance->category->label() }}</dd></div>
      @endif
      @if ($maintenance->isCalibration())
        <div><dt>{{ __('ui.fields.performed_by') }}</dt><dd>{{ $maintenance->performed_by ?? __('ui.common.none') }}</dd></div>
      @endif
      @if ($maintenance->result)
        <div><dt>{{ __('ui.fields.result') }}</dt><dd><x-badge :value="$maintenance->result" /></dd></div>
      @endif
      <div><dt>{{ __('ui.fields.cost') }}</dt><dd>{{ $maintenance->cost !== null ? number_format((float) $maintenance->cost, 2) : __('ui.common.none') }}</dd></div>
    </dl>
    @if ($maintenance->description)
      <p class="text-block">{{ $maintenance->description }}</p>
    @endif
    @if ($maintenance->spare_parts)
      <p class="text-block"><b>{{ __('ui.fields.spare_parts') }}:</b> {{ $maintenance->spare_parts }}</p>
    @endif
    @if ($maintenance->notes)
      <p class="text-block"><b>{{ __('ui.fields.notes') }}:</b> {{ $maintenance->notes }}</p>
    @endif
  </article>

  @can('complete', $maintenance)
    <article class="panel">
      <div class="panel-heading">
        <h2>{{ __('ui.maintenances.complete') }}</h2>
      </div>
      <form method="POST" action="{{ route('maintenances.completion.store', $maintenance) }}">
        @csrf
        <div class="form-grid">
          @if ($maintenance->isCalibration())
            <label>{{ __('ui.fields.result') }} *
              <select name="result" required>
                <option value="">{{ __('ui.common.choose') }}</option>
                @foreach (App\Enums\CalibrationResult::options() as $value => $label)
                  <option value="{{ $value }}" @selected(old('result') === $value)>{{ $label }}</option>
                @endforeach
              </select>
              <x-field-error field="result" />
            </label>
            <label>{{ __('ui.fields.performed_by') }}
              <input type="text" name="performed_by" value="{{ old('performed_by', $maintenance->performed_by) }}" maxlength="255">
              <x-field-error field="performed_by" />
            </label>
          @endif
          <label>{{ __('ui.fields.cost') }}
            <input type="number" name="cost" value="{{ old('cost') }}" min="0" max="99999999" step="0.01">
            <x-field-error field="cost" />
          </label>
          <label class="full-field">{{ __('ui.fields.spare_parts') }}
            <textarea name="spare_parts" rows="2" maxlength="1000">{{ old('spare_parts', $maintenance->spare_parts) }}</textarea>
            <x-field-error field="spare_parts" />
          </label>
          <label class="full-field">{{ __('ui.fields.notes') }}
            <textarea name="notes" rows="3" maxlength="2000">{{ old('notes') }}</textarea>
            <x-field-error field="notes" />
          </label>
        </div>
        <div class="modal-actions"><button type="submit" class="primary-btn">{{ __('ui.maintenances.complete') }}</button></div>
      </form>
    </article>
  @endcan

  @include('partials.comments', ['commentable' => $maintenance, 'comments' => $maintenance->comments, 'action' => route('maintenances.comments.store', $maintenance)])
@endsection
