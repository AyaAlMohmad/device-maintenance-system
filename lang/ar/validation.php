<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Validation Language Lines
    |--------------------------------------------------------------------------
    |
    | Only the rules this application uses are translated here. Any rule that
    | is missing falls back to the English message in lang/en/validation.php.
    |
    */

    'after' => 'يجب أن يكون :attribute تاريخاً بعد :date.',
    'after_or_equal' => 'يجب أن يكون :attribute تاريخاً بعد أو يساوي :date.',
    'before' => 'يجب أن يكون :attribute تاريخاً قبل :date.',
    'before_or_equal' => 'يجب أن يكون :attribute تاريخاً قبل أو يساوي :date.',
    'boolean' => 'يجب أن تكون قيمة :attribute صح أو خطأ.',
    'accepted' => 'يجب قبول :attribute.',
    'array' => 'يجب أن يكون :attribute قائمة.',
    'confirmed' => 'تأكيد :attribute غير مطابق.',
    'current_password' => 'كلمة المرور غير صحيحة.',
    'distinct' => 'يحتوي :attribute على قيمة مكررة.',
    'regex' => 'صيغة :attribute غير صالحة.',
    'required_if' => 'حقل :attribute مطلوب.',
    'required_without' => 'حقل :attribute مطلوب.',
    'date' => ':attribute ليس تاريخاً صالحاً.',
    'email' => 'يجب أن يكون :attribute بريداً إلكترونياً صالحاً.',
    'enum' => 'القيمة المختارة لـ :attribute غير صالحة.',
    'exists' => 'القيمة المختارة لـ :attribute غير صالحة.',
    'in' => 'القيمة المختارة لـ :attribute غير صالحة.',
    'integer' => 'يجب أن يكون :attribute عدداً صحيحاً.',
    'max' => [
        'array' => 'يجب ألا يحتوي :attribute على أكثر من :max عنصر.',
        'file' => 'يجب ألا يتجاوز حجم :attribute :max كيلوبايت.',
        'numeric' => 'يجب ألا يكون :attribute أكبر من :max.',
        'string' => 'يجب ألا يتجاوز :attribute :max حرفاً.',
    ],
    'min' => [
        'array' => 'يجب أن يحتوي :attribute على :min عنصر على الأقل.',
        'file' => 'يجب ألا يقل حجم :attribute عن :min كيلوبايت.',
        'numeric' => 'يجب ألا يكون :attribute أقل من :min.',
        'string' => 'يجب ألا يقل :attribute عن :min حرفاً.',
    ],
    'numeric' => 'يجب أن يكون :attribute رقماً.',
    'password' => [
        'letters' => 'يجب أن يحتوي :attribute على حرف واحد على الأقل.',
        'mixed' => 'يجب أن يحتوي :attribute على حرف كبير وحرف صغير على الأقل.',
        'numbers' => 'يجب أن يحتوي :attribute على رقم واحد على الأقل.',
        'symbols' => 'يجب أن يحتوي :attribute على رمز واحد على الأقل.',
        'uncompromised' => ':attribute ظهر في تسريب بيانات. يرجى اختيار قيمة أخرى.',
    ],
    'present' => 'يجب إرسال حقل :attribute.',
    'required' => 'حقل :attribute مطلوب.',
    'string' => 'يجب أن يكون :attribute نصاً.',
    'unique' => ':attribute مستخدم من قبل.',

    /*
    |--------------------------------------------------------------------------
    | Custom Validation Attributes
    |--------------------------------------------------------------------------
    */

    'attributes' => [
        'department_id' => 'القسم',
        'in_service_date' => 'تاريخ بدء الاستخدام',
        'warranty_expires_on' => 'انتهاء الضمان',
        'warranty_info' => 'معلومات الضمان',
        'spare_parts' => 'قطع الغيار المستبدلة',
        'occurred_at' => 'تاريخ حدوث العطل',
        'report_type' => 'نوع البلاغ',
        'fault_id' => 'العطل المرتبط',
        'username' => 'اسم المستخدم',
        'lab_ids' => 'المخابر المسندة',
        'technician_ids' => 'المخبريون المسؤولون',
        'technician_ids.*' => 'المخبري',
        'lab_ids.*' => 'المخبر',
        'current_password' => 'كلمة المرور الحالية',
        'manager_id' => 'الإدارة المسؤولة',
        'department' => 'القسم',
        'is_active' => 'حالة الحساب',
        'category' => 'تصنيف الصيانة',
        'performed_by' => 'الجهة المنفذة',
        'device_ids' => 'الأجهزة',
        'device_ids.*' => 'الجهاز',
        'institute_name' => 'اسم المؤسسة',
        'phone' => 'رقم التواصل',
        'timezone' => 'المنطقة الزمنية',
        'result' => 'نتيجة المعايرة',
        'cost' => 'التكلفة',
        'name' => 'الاسم',
        'email' => 'البريد الإلكتروني',
        'password' => 'كلمة المرور',
        'role' => 'الدور',
        'location' => 'الموقع',
        'description' => 'الوصف',
        'supervisor_id' => 'الإدارة',
        'lab_id' => 'المخبر',
        'type' => 'نوع الجهاز',
        'brand' => 'الشركة المصنّعة',
        'model' => 'الطراز',
        'serial_number' => 'الرقم التسلسلي',
        'specifications' => 'المواصفات',
        'purchase_date' => 'تاريخ الشراء',
        'status' => 'الحالة',
        'notes' => 'الملاحظات',
        'device_id' => 'الجهاز',
        'fault_type_id' => 'نوع العطل',
        'severity' => 'درجة الخطورة',
        'assigned_to' => 'المخبري المكلّف',
        'resolution_notes' => 'ملاحظات الإصلاح',
        'technician_id' => 'المخبري',
        'title' => 'العنوان',
        'scheduled_date' => 'تاريخ الصيانة',
        'interval_days' => 'الفاصل الدوري بالأيام',
    ],

];
