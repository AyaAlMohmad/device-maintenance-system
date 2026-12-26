@props(['device'])
{{-- A technician sees a device outside their labs only because of work assigned to them. --}}
@if (auth()->user()->isTechnician() && ! auth()->user()->canAccessLab($device->lab_id))
  <span class="badge info">{{ __('ui.devices.assigned_to_you') }}</span>
@endif
