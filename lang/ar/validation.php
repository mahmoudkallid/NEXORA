<?php

return [
    'required' => 'حقل :attribute مطلوب.',
    'required_without' => 'أدخل :attribute.',
    'email' => 'أدخل بريدًا إلكترونيًا صحيحًا.',
    'unique' => ':attribute مستخدم مسبقًا.',
    'confirmed' => 'تأكيد :attribute غير مطابق.',
    'string' => 'يجب أن يكون :attribute نصًا.',
    'array' => 'قائمة :attribute غير صحيحة.',
    'list' => 'قائمة :attribute غير صحيحة.',
    'distinct' => 'لا تكرر العنوان نفسه.',
    'digits' => 'يجب أن يتكون :attribute من :digits خانات.',
    'prohibits' => 'أدخل رمز التحقق أو كود الاسترداد، أحدهما فقط.',
    'min' => ['string' => 'يجب ألا يقل :attribute عن :min محارف.'],
    'max' => [
        'string' => 'يجب ألا يتجاوز :attribute :max محرفًا.',
        'array' => 'الحد الأقصى لقائمة :attribute هو :max عناصر.',
    ],
    'attributes' => [
        'name' => 'الاسم', 'email' => 'البريد الإلكتروني', 'password' => 'كلمة المرور',
        'phone' => 'رقم الهاتف', 'city' => 'المدينة', 'area' => 'المنطقة',
        'addresses' => 'العناوين', 'addresses.*' => 'عنوان التوصيل',
        'code' => 'رمز التحقق', 'recovery_code' => 'كود الاسترداد',
    ],
];
