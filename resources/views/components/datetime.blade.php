@props(['value', 'format' => 'Y-m-d H:i'])
{{-- Times are stored in the application's timezone and shown in the institute's. --}}
{{ $value?->copy()->setTimezone(App\Models\Setting::values()['timezone'])->format($format) ?? __('ui.common.none') }}
