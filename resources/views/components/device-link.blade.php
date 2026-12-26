@props(['device'])
@can('view', $device)
  <a href="{{ route('devices.show', $device) }}">{{ $device->name }}</a>
@else
  {{ $device->name }}
@endcan
