<article class="panel">
  <div class="panel-heading">
    <div>
      <h2>{{ __('ui.schedule.title') }}</h2>
      <p>{{ __('ui.schedule.subtitle') }}</p>
    </div>
  </div>
  <div class="schedule-list">
    @forelse ($schedule as $group)
      @php
          $first = $group->first();
          $labCounts = $group->countBy(fn ($item) => $item->device->lab->name);
          $daysLeft = (int) today()->diffInDays($first->scheduled_date, false);
      @endphp
      <div class="schedule-row">
        <div class="schedule-date"><b>{{ $first->scheduled_date->format('d') }}</b><small>{{ $first->scheduled_date->translatedFormat('F') }}</small></div>
        <div class="schedule-info">
          <b><a href="{{ route('maintenances.show', $first) }}">{{ $first->title }}</a>@if ($first->category) · {{ $first->category->label() }}@endif</b>
          <small>{{ $labCounts->map(fn ($count, $lab) => $lab.' · '.__('ui.schedule.devices_count', ['count' => $count]))->implode(' ، ') }}</small>
        </div>
        @if ($daysLeft < 0)
          <span class="badge danger">{{ __('ui.maintenances.overdue') }}</span>
        @elseif ($daysLeft <= 7)
          <span class="badge warning">{{ __('ui.schedule.soon') }}</span>
        @else
          <span class="badge info">{{ __('ui.schedule.scheduled') }}</span>
        @endif
      </div>
    @empty
      <p class="note">{{ __('ui.common.empty') }}</p>
    @endforelse
  </div>
</article>
