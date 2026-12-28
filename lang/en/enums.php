<?php

return [

    'user_role' => [
        'admin' => 'System Admin',
        'supervisor' => 'Management',
        'technician' => 'Lab Staff',
    ],

    'device_status' => [
        'working' => 'Working',
        'faulty' => 'Faulty',
        'under_maintenance' => 'Under maintenance',
        'out_of_service' => 'Out of service',
    ],

    'device_type' => [
        'measurement' => 'Measurement',
        'computer' => 'Desktop computer',
        'laptop' => 'Laptop',
        'printer' => 'Printer',
        'projector' => 'Projector',
        'network' => 'Network device',
        'other' => 'Other',
    ],

    'fault_severity' => [
        'low' => 'Low',
        'medium' => 'Medium',
        'high' => 'High',
        'critical' => 'Critical',
    ],

    'fault_status' => [
        'pending' => 'Pending',
        'in_progress' => 'In progress',
        'resolved' => 'Resolved',
        'unrepairable' => 'Cannot be repaired',
    ],

    'maintenance_status' => [
        'in_progress' => 'In progress',
        'scheduled' => 'Scheduled',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
    ],

    'maintenance_type' => [
        'corrective' => 'Corrective (fault repair)',
        'preventive' => 'Preventive maintenance',
        'calibration' => 'Calibration',
    ],

    'calibration_result' => [
        'passed' => 'Passed',
        'adjusted' => 'Calibrated and adjusted',
        'failed' => 'Failed',
    ],

    'maintenance_category' => [
        'inspection' => 'Periodic inspection',
        'cleaning' => 'Cleaning',
        'performance_test' => 'Performance test',
    ],

    'calibration_validity' => [
        'valid' => 'Valid',
        'due_soon' => 'Due soon',
        'overdue' => 'Overdue',
        'unscheduled' => 'Not scheduled',
    ],

    'fault_report_type' => [
        'breakdown' => 'Breakdown',
        'inspection_needed' => 'Needs inspection',
        'replacement_needed' => 'Needs replacement',
    ],

    'warranty_status' => [
        'valid' => 'Valid',
        'expiring' => 'Expires soon',
        'expired' => 'Expired',
    ],

];
