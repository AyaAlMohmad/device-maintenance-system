<?php

return [

    'lab' => [
        'created' => 'The lab was created.',
        'updated' => 'The lab was updated.',
        'deleted' => 'The lab was deleted.',
        'has_devices' => 'This lab still contains devices. Move or delete them first.',
    ],

    'device' => [
        'created' => 'The device was added.',
        'updated' => 'The device was updated.',
        'deleted' => 'The device was deleted.',
    ],

    'fault_type' => [
        'created' => 'The fault type was created.',
        'updated' => 'The fault type was updated.',
        'deleted' => 'The fault type was deleted.',
        'in_use' => 'This fault type is used by reported faults and cannot be deleted.',
    ],

    'fault' => [
        'reported' => 'The fault was reported.',
        'updated' => 'The fault was updated.',
        'deleted' => 'The fault was deleted.',
        'assigned' => 'The fault assignment was updated.',
        'status_updated' => 'The fault status was updated.',
    ],

    'maintenance' => [
        'created' => 'The maintenance was scheduled.',
        'updated' => 'The maintenance was updated.',
        'deleted' => 'The maintenance was deleted.',
        'completed' => 'The maintenance was marked as completed.',
        'completed_next_scheduled' => 'The maintenance was completed. The next one is scheduled for :date.',
    ],

    'comment' => [
        'created' => 'The comment was added.',
        'deleted' => 'The comment was deleted.',
    ],

    'notification' => [
        'maintenance_overdue' => ':type for :device is overdue. It was due on :date.',
        'maintenance_upcoming' => ':type for :device is due on :date.',
        'device_replacement' => ':device reaches the end of its expected life on :date. Plan its replacement.',
        'fault_comment' => ':user commented on a fault of :device.',
        'maintenance_comment' => ':user commented on a maintenance of :device.',
        'all_read' => 'All notifications were marked as read.',
    ],

    'user' => [
        'created' => 'The user was created.',
        'updated' => 'The user was updated.',
        'deleted' => 'The user was deleted.',
    ],

];
