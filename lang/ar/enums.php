<?php

return [

    'user_role' => [
        'admin' => 'مدير النظام',
        'supervisor' => 'مشرف مخبر',
        'technician' => 'فني صيانة',
    ],

    'device_status' => [
        'working' => 'يعمل',
        'faulty' => 'معطّل',
        'under_maintenance' => 'قيد الصيانة',
        'out_of_service' => 'خارج الخدمة',
    ],

    'device_type' => [
        'computer' => 'حاسوب مكتبي',
        'laptop' => 'حاسوب محمول',
        'printer' => 'طابعة',
        'projector' => 'جهاز إسقاط',
        'network' => 'جهاز شبكة',
        'other' => 'أخرى',
    ],

    'fault_severity' => [
        'low' => 'منخفضة',
        'medium' => 'متوسطة',
        'high' => 'عالية',
        'critical' => 'حرجة',
    ],

    'fault_status' => [
        'pending' => 'بانتظار المعالجة',
        'in_progress' => 'قيد الإصلاح',
        'resolved' => 'تم الإصلاح',
        'unrepairable' => 'غير قابل للإصلاح',
    ],

    'maintenance_status' => [
        'scheduled' => 'مجدولة',
        'completed' => 'منجزة',
        'cancelled' => 'ملغاة',
    ],

    'maintenance_type' => [
        'preventive' => 'صيانة دورية',
        'calibration' => 'معايرة',
    ],

    'calibration_result' => [
        'passed' => 'ناجحة',
        'adjusted' => 'تمت المعايرة والضبط',
        'failed' => 'فاشلة',
    ],

];
