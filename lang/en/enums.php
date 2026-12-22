<?php

return [

    'user_role' => [
        'admin' => 'Administrator',
        'supervisor' => 'Lab supervisor',
        'technician' => 'Maintenance technician',
    ],

    'device_status' => [
        'working' => 'Working',
        'faulty' => 'Faulty',
        'under_maintenance' => 'Under maintenance',
        'out_of_service' => 'Out of service',
    ],

    'device_type' => [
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
        'scheduled' => 'Scheduled',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
    ],

    'maintenance_type' => [
        'preventive' => 'Preventive maintenance',
        'calibration' => 'Calibration',
    ],

    'calibration_result' => [
        'passed' => 'Passed',
        'adjusted' => 'Calibrated and adjusted',
        'failed' => 'Failed',
    ],

];
