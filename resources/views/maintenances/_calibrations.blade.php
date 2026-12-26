<article class="panel table-panel">
  <div class="panel-heading">
    <h2>{{ __('ui.calibration.title') }}</h2>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>{{ __('ui.fields.device') }}</th>
          <th>{{ __('ui.calibration.last_date') }}</th>
          <th>{{ __('ui.calibration.next_date') }}</th>
          <th>{{ __('ui.fields.result') }}</th>
          <th>{{ __('ui.fields.performed_by') }}</th>
          <th>{{ __('ui.fields.status') }}</th>
        </tr>
      </thead>
      <tbody>
        @forelse ($calibrationRows as $row)
          <tr>
            <td><a href="{{ route('devices.show', $row['device']) }}">{{ $row['device']->name }}</a><br><small>{{ $row['device']->lab->name }}</small></td>
            <td><x-datetime :value="$row['last']?->completed_at" format="Y-m-d" /></td>
            <td>
              @if ($row['next'])
                <a href="{{ route('maintenances.show', $row['next']) }}">{{ $row['next']->scheduled_date->toDateString() }}</a>
              @else
                {{ __('ui.common.none') }}
              @endif
            </td>
            <td>
              @if ($row['last']?->result)
                <x-badge :value="$row['last']->result" />
              @else
                {{ __('ui.common.none') }}
              @endif
            </td>
            <td>{{ $row['last']?->performed_by ?? __('ui.common.none') }}</td>
            <td><x-badge :value="$row['validity']" /></td>
          </tr>
        @empty
          <tr><td colspan="6">{{ __('ui.common.empty') }}</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</article>
