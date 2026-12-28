@php
    $hideDevice ??= false;
@endphp
<div class="table-wrap">
  <table>
    <thead>
      <tr>
        <th>{{ __('ui.fields.title') }}</th>
        @unless ($hideDevice)
          <th>{{ __('ui.fields.device') }}</th>
        @endunless
        <th>{{ __('ui.fields.type') }}</th>
        @if ($hideDevice)
          <th>{{ __('ui.fields.spare_parts') }}</th>
        @endif
        <th>{{ __('ui.fields.technician') }}</th>
        <th>{{ __('ui.fields.scheduled_date') }}</th>
        <th>{{ __('ui.fields.completed_at') }}</th>
        <th>{{ __('ui.fields.result') }}</th>
        <th>{{ __('ui.fields.status') }}</th>
        <th>{{ __('ui.common.actions') }}</th>
      </tr>
    </thead>
    <tbody>
      @forelse ($maintenances as $maintenance)
        <tr>
          <td><a href="{{ route('maintenances.show', $maintenance) }}">{{ $maintenance->title }}</a></td>
          @unless ($hideDevice)
            <td><x-device-link :device="$maintenance->device" /><br><small>{{ $maintenance->device->lab->name }}</small></td>
          @endunless
          <td>{{ $maintenance->type->label() }}</td>
          @if ($hideDevice)
            <td>{{ $maintenance->spare_parts ?? __('ui.common.none') }}</td>
          @endif
          <td>{{ $maintenance->technician?->name ?? __('ui.common.unassigned') }}</td>
          <td>{{ $maintenance->scheduled_date->toDateString() }}</td>
          <td><x-datetime :value="$maintenance->completed_at" format="Y-m-d" /></td>
          <td>
            @if ($maintenance->result)
              <x-badge :value="$maintenance->result" />
            @else
              {{ __('ui.common.none') }}
            @endif
          </td>
          <td>
            <x-badge :value="$maintenance->status" />
            @if ($maintenance->isOverdue())
              <span class="badge danger">{{ __('ui.maintenances.overdue') }}</span>
            @endif
          </td>
          <td>
            <div class="actions">
              <a class="secondary-btn" href="{{ route('maintenances.show', $maintenance) }}">{{ __('ui.actions.view') }}</a>
              @can('update', $maintenance)
                <a class="secondary-btn" href="{{ route('maintenances.edit', $maintenance) }}">{{ __('ui.actions.edit') }}</a>
              @endcan
              @can('delete', $maintenance)
                <x-delete-button :action="route('maintenances.destroy', $maintenance)" />
              @endcan
            </div>
          </td>
        </tr>
      @empty
        <tr><td colspan="9">{{ __('ui.common.empty') }}</td></tr>
      @endforelse
    </tbody>
  </table>
</div>
