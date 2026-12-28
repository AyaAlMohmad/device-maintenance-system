<div class="table-wrap">
  <table>
    <thead>
      <tr>
        <th>{{ __('ui.fields.serial_number') }}</th>
        <th>{{ __('ui.fields.name') }}</th>
        <th>{{ __('ui.fields.type') }}</th>
        <th>{{ __('ui.fields.lab') }}</th>
        <th>{{ __('ui.fields.department') }}</th>
        <th>{{ __('ui.fields.status') }}</th>
        <th>{{ __('ui.fields.purchase_date') }}</th>
        <th>{{ __('ui.fields.remaining_life') }}</th>
        <th>{{ __('ui.common.actions') }}</th>
      </tr>
    </thead>
    <tbody>
      @forelse ($devices as $device)
        <tr>
          <td>{{ $device->serial_number }}</td>
          <td><a href="{{ route('devices.show', $device) }}">{{ $device->name }}</a> <x-task-badge :device="$device" /></td>
          <td>{{ $device->type->label() }}</td>
          <td>{{ $device->lab->name }}</td>
          <td>{{ $device->lab->department?->name ?? __('ui.common.none') }}</td>
          <td><x-badge :value="$device->status" /></td>
          <td>{{ $device->purchase_date?->toDateString() ?? __('ui.common.none') }}</td>
          <td><x-lifetime :device="$device" /></td>
          <td>
            <div class="actions">
              <a class="secondary-btn" href="{{ route('devices.show', $device) }}">{{ __('ui.actions.view') }}</a>
              @can('update', $device)
                <a class="secondary-btn" href="{{ route('devices.edit', $device) }}">{{ __('ui.actions.edit') }}</a>
              @endcan
              @can('delete', $device)
                <x-delete-button :action="route('devices.destroy', $device)" />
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
