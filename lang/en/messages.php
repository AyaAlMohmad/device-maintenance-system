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
        'occurred_in_future' => 'The fault cannot have occurred in the future.',
        'reported' => 'The fault was reported.',
        'updated' => 'The fault was updated.',
        'deleted' => 'The fault was deleted.',
        'assigned' => 'The fault assignment was updated.',
        'status_updated' => 'The fault status was updated.',
    ],

    'maintenance' => [
        'started' => 'The maintenance was started.',
        'created_many' => 'Maintenance was scheduled for :count devices.',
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
        'warranty_expiry' => 'The warranty of :device expires on :date.',
        'fault_reported_inspection_needed' => ':user reported that :device needs inspection.',
        'fault_reported_replacement_needed' => ':user reported that :device needs replacement.',
        'fault_assigned_other' => ':user assigned the fault on :device to :technician.',
        'fault_unassigned_you' => ':user removed you from the fault on :device.',
        'fault_unassigned' => ':user unassigned the fault on :device.',
        'fault_updated' => ':user edited the fault on :device.',
        'fault_deleted' => ':user deleted the fault on :device.',
        'maintenance_scheduled' => ':user scheduled :type for :device on :date.',
        'maintenance_reassigned' => ':user assigned :type for :device to :technician.',
        'maintenance_unassigned_you' => ':user removed you from :type for :device.',
        'maintenance_unassigned' => ':user unassigned :type for :device.',
        'maintenance_updated' => ':user edited :type for :device.',
        'maintenance_started' => ':user started :type for :device.',
        'maintenance_cancelled' => ':user cancelled :type for :device.',
        'maintenance_deleted' => ':user deleted :type for :device.',
        'account_created' => ':user created your account.',
        'account_updated' => ':user updated your account details.',
        'account_deactivated' => ':user suspended your account.',
        'account_reactivated' => ':user reactivated your account.',
        'account_role' => ':user changed your role to :role.',
        'account_manager' => ':user linked you to management :manager.',
        'account_manager_removed' => ':user removed your link to management.',
        'account_labs' => ':user changed your assigned labs.',
        'account_password' => ':user reset your password.',
        'account_deleted' => ':user deleted the account of :account.',
        'team_added' => ':user added :account to your team.',
        'team_removed' => ':user removed :account from your team.',
        'team_updated' => ':user updated the account of your lab staff member :account.',
        'technician_created' => ':user created the lab staff account :account.',
        'technician_updated' => ':user updated the lab staff account :account.',
        'technician_deleted' => ':user deleted the lab staff account :account.',
        'lab_created' => ':user created the lab :lab.',
        'lab_updated' => ':user updated the lab :lab.',
        'lab_deleted' => ':user deleted the lab :lab.',
        'lab_supervisor_assigned' => ':user assigned the management of :lab to you.',
        'lab_supervisor_removed' => ':user removed you from the management of :lab.',
        'lab_technician_added' => ':user assigned the lab :lab to you.',
        'lab_technician_removed' => ':user removed you from the lab :lab.',
        'device_created' => ':user added the device :device to :lab.',
        'device_updated' => ':user updated the device :device.',
        'device_deleted' => ':user deleted the device :device.',
        'fault_reported' => ':user reported a fault on :device.',
        'fault_assigned' => ':user assigned you a fault on :device.',
        'fault_status' => ':user changed the fault on :device to: :status.',
        'maintenance_assigned' => ':user assigned you :type for :device on :date.',
        'maintenance_completed' => ':user completed :type for :device.',
        'maintenance_overdue' => ':type for :device is overdue. It was due on :date.',
        'maintenance_upcoming' => ':type for :device is due on :date.',
        'device_replacement' => ':device reaches the end of its expected life on :date. Plan its replacement.',
        'fault_comment' => ':user commented on a fault of :device.',
        'maintenance_comment' => ':user commented on a maintenance of :device.',
        'all_read' => 'All notifications were marked as read.',
    ],

    'user' => [
        'cannot_deactivate_self' => 'You cannot deactivate your own account.',
        'created' => 'The user was created.',
        'updated' => 'The user was updated.',
        'deleted' => 'The user was deleted.',
    ],

    'settings' => [
        'updated' => 'The settings were saved.',
    ],

    'account' => [
        'updated' => 'Your account was updated.',
        'password_updated' => 'Your password was changed.',
        'deleted' => 'Your account was deleted.',
        'last_admin' => 'The last active System Admin account cannot be deleted.',
    ],

    'department' => [
        'created' => 'The department was created.',
        'updated' => 'The department was updated.',
        'deleted' => 'The department was deleted.',
    ],

];
