<article class="panel table-panel">
  <div class="panel-heading"><h2>{{ $title }}</h2></div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>{{ $label }}</th>
          <th>{{ __('ui.reports.devices_total') }}</th>
          <th>{{ __('ui.reports.devices_working') }}</th>
          <th>{{ __('ui.reports.devices_faulty') }}</th>
          <th>{{ __('ui.reports.readiness') }}</th>
        </tr>
      </thead>
      <tbody>
        @forelse ($rows as $row)
          <tr>
            <td>{{ $row['name'] ?: __('ui.departments.none') }}</td>
            <td>{{ $row['total'] }}</td>
            <td>{{ $row['working'] }}</td>
            <td>{{ $row['faulty'] }}</td>
            <td>{{ $row['readiness'] }}%</td>
          </tr>
        @empty
          <tr><td colspan="5">{{ __('ui.common.empty') }}</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</article>
