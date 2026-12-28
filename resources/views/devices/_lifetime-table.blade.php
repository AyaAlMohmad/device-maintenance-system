<div class="table-wrap">
  <table>
    <thead>
      <tr>
        <th>{{ __('ui.fields.device') }}</th>
        <th>{{ __('ui.fields.lab') }}</th>
        <th>{{ __('ui.fields.service_start') }}</th>
        <th>{{ __('ui.fields.expected_lifetime_years') }}</th>
        <th>{{ __('ui.fields.retires_on') }}</th>
        <th>{{ __('ui.fields.remaining_life') }}</th>
      </tr>
    </thead>
    <tbody>
      @forelse ($devices as $device)
        <tr>
          <td><a href="{{ route('devices.show', $device) }}">{{ $device->name }}</a></td>
          <td>{{ $device->lab->name }}</td>
          <td>{{ $device->lifetimeStartDate()?->toDateString() ?? __('ui.common.none') }}</td>
          <td>{{ $device->expected_lifetime_years ?? __('ui.common.none') }}</td>
          <td>{{ $device->retires_on?->toDateString() ?? __('ui.common.none') }}</td>
          <td><x-lifetime :device="$device" /></td>
        </tr>
      @empty
        <tr><td colspan="6">{{ __('ui.common.empty') }}</td></tr>
      @endforelse
    </tbody>
  </table>
</div>
