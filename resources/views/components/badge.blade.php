@props(['value'])
@php
    $color = match ($value->value) {
        'working', 'resolved', 'completed', 'passed', 'valid' => 'success',
        'faulty', 'pending', 'high', 'adjusted', 'due_soon' => 'warning',
        'out_of_service', 'unrepairable', 'critical', 'failed', 'overdue' => 'danger',
        'under_maintenance', 'in_progress', 'scheduled', 'medium', 'admin' => 'info',
        'breakdown', 'expired' => 'danger',
        'replacement_needed', 'expiring' => 'warning',
        'inspection_needed' => 'info',
        default => 'normal',
    };
@endphp
<span {{ $attributes->class(['badge', $color]) }}>{{ $value->label() }}</span>
