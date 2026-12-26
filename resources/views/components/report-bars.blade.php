@props(['items'])
@php
    $total = collect($items)->sum();
@endphp
<div class="report-bars">
  @forelse ($items as $label => $count)
    <div>
      <span>{{ $label }}</span>
      <div class="bar-track"><i style="width: {{ $total > 0 ? round($count / $total * 100) : 0 }}%"></i></div>
      <b>{{ $count }}</b>
    </div>
  @empty
    <p class="note">{{ __('ui.common.empty') }}</p>
  @endforelse
</div>
