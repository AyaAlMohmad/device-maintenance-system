@props(['device', 'bar' => true, 'text' => true])
@php
    $remainingDays = $device->remainingLifetimeDays();
@endphp
@if ($remainingDays === null)
  {{ __('ui.common.none') }}
@else
  @if ($bar)
    <div @class(['progress', 'warning-progress' => $device->lifetimeUsedPercentage() >= 80 || $device->needsReplacement()])><i style="width: {{ $device->lifetimeUsedPercentage() }}%"></i></div>
  @endif
  @if ($text)
    <small>{{ $remainingDays < 0 ? __('ui.devices.expired_days', ['days' => abs($remainingDays)]) : __('ui.devices.remaining_days', ['days' => $remainingDays]) }}</small>
  @endif
@endif
