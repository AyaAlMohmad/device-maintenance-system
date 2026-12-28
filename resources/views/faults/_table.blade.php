@php
    $hideDevice ??= false;
@endphp
<div class="table-wrap">
  <table>
    <thead>
      <tr>
        <th>#</th>
        @unless ($hideDevice)
          <th>{{ __('ui.fields.device') }}</th>
        @endunless
        <th>{{ __('ui.fields.fault_type') }}</th>
        <th>{{ __('ui.fields.severity') }}</th>
        <th>{{ __('ui.fields.technician') }}</th>
        <th>{{ __('ui.fields.occurred_at') }}</th>
        <th>{{ __('ui.fields.status') }}</th>
        <th>{{ __('ui.common.actions') }}</th>
      </tr>
    </thead>
    <tbody>
      @forelse ($faults as $fault)
        <tr>
          <td>{{ $fault->id }}</td>
          @unless ($hideDevice)
            <td><x-device-link :device="$fault->device" /><br><small>{{ $fault->device->lab->name }}</small></td>
          @endunless
          <td>{{ $fault->faultType->name }} <x-badge :value="$fault->report_type" /></td>
          <td><x-badge :value="$fault->severity" /></td>
          <td>{{ $fault->technician?->name ?? __('ui.common.unassigned') }}</td>
          <td><x-datetime :value="$fault->occurred_at ?? $fault->created_at" format="Y-m-d" /></td>
          <td><x-badge :value="$fault->status" /></td>
          <td>
            <div class="actions">
              <a class="secondary-btn" href="{{ route('faults.show', $fault) }}">{{ __('ui.actions.view') }}</a>
              @can('update', $fault)
                <a class="secondary-btn" href="{{ route('faults.edit', $fault) }}">{{ __('ui.actions.edit') }}</a>
              @endcan
              @can('delete', $fault)
                <x-delete-button :action="route('faults.destroy', $fault)" />
              @endcan
            </div>
          </td>
        </tr>
      @empty
        <tr><td colspan="8">{{ __('ui.common.empty') }}</td></tr>
      @endforelse
    </tbody>
  </table>
</div>
