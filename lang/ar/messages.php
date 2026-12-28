<?php

return [

    'lab' => [
        'created' => 'تم إنشاء المخبر.',
        'updated' => 'تم تعديل المخبر.',
        'deleted' => 'تم حذف المخبر.',
        'has_devices' => 'ما زال هذا المخبر يحتوي على أجهزة. انقلها أو احذفها أولاً.',
    ],

    'device' => [
        'created' => 'تمت إضافة الجهاز.',
        'updated' => 'تم تعديل الجهاز.',
        'deleted' => 'تم حذف الجهاز.',
    ],

    'fault_type' => [
        'created' => 'تم إنشاء نوع العطل.',
        'updated' => 'تم تعديل نوع العطل.',
        'deleted' => 'تم حذف نوع العطل.',
        'in_use' => 'نوع العطل هذا مستخدم في أعطال مسجّلة ولا يمكن حذفه.',
    ],

    'fault' => [
        'occurred_in_future' => 'لا يمكن أن يكون تاريخ حدوث العطل في المستقبل.',
        'reported' => 'تم تسجيل العطل.',
        'updated' => 'تم تعديل العطل.',
        'deleted' => 'تم حذف العطل.',
        'assigned' => 'تم تحديث المخبري المكلّف بالعطل.',
        'status_updated' => 'تم تحديث حالة العطل.',
    ],

    'maintenance' => [
        'started' => 'بدأ تنفيذ الصيانة.',
        'created_many' => 'تمت جدولة الصيانة لعدد :count من الأجهزة.',
        'created' => 'تمت جدولة الصيانة.',
        'updated' => 'تم تعديل الصيانة.',
        'deleted' => 'تم حذف الصيانة.',
        'completed' => 'تم تسجيل إنجاز الصيانة.',
        'completed_next_scheduled' => 'تم إنجاز الصيانة. الصيانة القادمة مجدولة بتاريخ :date.',
    ],

    'comment' => [
        'created' => 'تمت إضافة التعليق.',
        'deleted' => 'تم حذف التعليق.',
    ],

    'notification' => [
        'warranty_expiry' => 'ينتهي ضمان الجهاز :device بتاريخ :date.',
        'fault_reported_inspection_needed' => 'أبلغ :user أن الجهاز :device يحتاج فحصاً.',
        'fault_reported_replacement_needed' => 'أبلغ :user أن الجهاز :device يحتاج استبدالاً.',
        'fault_assigned_other' => 'قام :user بإسناد العطل في الجهاز :device إلى :technician.',
        'fault_unassigned_you' => 'قام :user بإلغاء تكليفك بالعطل في الجهاز :device.',
        'fault_unassigned' => 'قام :user بإلغاء تكليف المخبري بالعطل في الجهاز :device.',
        'fault_updated' => 'قام :user بتعديل العطل في الجهاز :device.',
        'fault_deleted' => 'قام :user بحذف العطل في الجهاز :device.',
        'maintenance_scheduled' => 'قام :user بجدولة :type للجهاز :device بتاريخ :date.',
        'maintenance_reassigned' => 'قام :user بإسناد :type للجهاز :device إلى :technician.',
        'maintenance_unassigned_you' => 'قام :user بإلغاء تكليفك بمهمة :type للجهاز :device.',
        'maintenance_unassigned' => 'قام :user بإلغاء تكليف المخبري بمهمة :type للجهاز :device.',
        'maintenance_updated' => 'قام :user بتعديل :type للجهاز :device.',
        'maintenance_started' => 'بدأ :user تنفيذ :type للجهاز :device.',
        'maintenance_cancelled' => 'قام :user بإلغاء :type للجهاز :device.',
        'maintenance_deleted' => 'قام :user بحذف :type للجهاز :device.',
        'account_created' => 'قام :user بإنشاء حسابك.',
        'account_updated' => 'قام :user بتعديل بيانات حسابك.',
        'account_deactivated' => 'قام :user بإيقاف حسابك.',
        'account_reactivated' => 'قام :user بإعادة تفعيل حسابك.',
        'account_role' => 'قام :user بتغيير دورك إلى :role.',
        'account_manager' => 'قام :user بربطك بالإدارة :manager.',
        'account_manager_removed' => 'قام :user بإلغاء ارتباطك بالإدارة.',
        'account_labs' => 'قام :user بتعديل المخابر المسندة إليك.',
        'account_password' => 'قام :user بإعادة تعيين كلمة مرورك.',
        'account_deleted' => 'قام :user بحذف حساب :account.',
        'team_added' => 'قام :user بإضافة :account إلى فريقك.',
        'team_removed' => 'قام :user بإزالة :account من فريقك.',
        'team_updated' => 'قام :user بتعديل حساب المخبري :account.',
        'technician_created' => 'قام :user بإنشاء حساب المخبري :account.',
        'technician_updated' => 'قام :user بتعديل حساب المخبري :account.',
        'technician_deleted' => 'قام :user بحذف حساب المخبري :account.',
        'lab_created' => 'قام :user بإنشاء المخبر :lab.',
        'lab_updated' => 'قام :user بتعديل المخبر :lab.',
        'lab_deleted' => 'قام :user بحذف المخبر :lab.',
        'lab_supervisor_assigned' => 'قام :user بإسناد الإشراف على المخبر :lab إليك.',
        'lab_supervisor_removed' => 'قام :user بإلغاء إشرافك على المخبر :lab.',
        'lab_technician_added' => 'قام :user بإسناد المخبر :lab إليك.',
        'lab_technician_removed' => 'قام :user بإزالتك من المخبر :lab.',
        'device_created' => 'قام :user بإضافة الجهاز :device إلى المخبر :lab.',
        'device_updated' => 'قام :user بتعديل الجهاز :device.',
        'device_deleted' => 'قام :user بحذف الجهاز :device.',
        'fault_reported' => 'أبلغ :user عن عطل في الجهاز :device.',
        'fault_assigned' => 'كلّفك :user بإصلاح عطل في الجهاز :device.',
        'fault_status' => 'غيّر :user حالة العطل في الجهاز :device إلى: :status.',
        'maintenance_assigned' => 'كلّفك :user بمهمة :type للجهاز :device بتاريخ :date.',
        'maintenance_completed' => 'أنجز :user مهمة :type للجهاز :device.',
        'maintenance_overdue' => 'تأخر موعد :type للجهاز :device، وكان مقرراً بتاريخ :date.',
        'maintenance_upcoming' => 'اقترب موعد :type للجهاز :device بتاريخ :date.',
        'device_replacement' => 'ينتهي العمر التشغيلي المتوقع للجهاز :device بتاريخ :date، يُرجى التخطيط لاستبداله.',
        'fault_comment' => 'أضاف :user تعليقاً على عطل في الجهاز :device.',
        'maintenance_comment' => 'أضاف :user تعليقاً على صيانة الجهاز :device.',
        'all_read' => 'تم تعليم جميع الإشعارات كمقروءة.',
    ],

    'user' => [
        'cannot_deactivate_self' => 'لا يمكنك إيقاف حسابك الخاص.',
        'created' => 'تم إنشاء المستخدم.',
        'updated' => 'تم تعديل المستخدم.',
        'deleted' => 'تم حذف المستخدم.',
    ],

    'settings' => [
        'updated' => 'تم حفظ الإعدادات.',
    ],

    'account' => [
        'updated' => 'تم تحديث بيانات حسابك.',
        'password_updated' => 'تم تغيير كلمة المرور.',
        'deleted' => 'تم حذف حسابك.',
        'last_admin' => 'لا يمكن حذف آخر حساب مدير نظام فعّال.',
    ],

    'department' => [
        'created' => 'تم إنشاء القسم.',
        'updated' => 'تم تعديل القسم.',
        'deleted' => 'تم حذف القسم.',
    ],

];
