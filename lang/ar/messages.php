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
        'reported' => 'تم تسجيل العطل.',
        'updated' => 'تم تعديل العطل.',
        'deleted' => 'تم حذف العطل.',
        'assigned' => 'تم تحديث الفني المكلّف بالعطل.',
        'status_updated' => 'تم تحديث حالة العطل.',
    ],

    'maintenance' => [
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
        'maintenance_overdue' => 'تأخر موعد :type للجهاز :device، وكان مقرراً بتاريخ :date.',
        'maintenance_upcoming' => 'اقترب موعد :type للجهاز :device بتاريخ :date.',
        'device_replacement' => 'ينتهي العمر التشغيلي المتوقع للجهاز :device بتاريخ :date، يُرجى التخطيط لاستبداله.',
        'fault_comment' => 'أضاف :user تعليقاً على عطل في الجهاز :device.',
        'maintenance_comment' => 'أضاف :user تعليقاً على صيانة الجهاز :device.',
        'all_read' => 'تم تعليم جميع الإشعارات كمقروءة.',
    ],

    'user' => [
        'created' => 'تم إنشاء المستخدم.',
        'updated' => 'تم تعديل المستخدم.',
        'deleted' => 'تم حذف المستخدم.',
    ],

];
