<?php

return [
    'store_project' => [
        'template_id.required' => 'اختر نوع الموقع أولاً.',
        'template_id.integer' => 'نوع الموقع المختار غير صحيح.',
        'template_id.exists' => 'القالب المختار غير متاح.',
        'title.required' => 'اكتب اسماً للمشروع.',
        'title.string' => 'اسم المشروع يجب أن يكون نصاً.',
        'title.max' => 'اسم المشروع يجب ألا يتجاوز 255 حرفاً.',
        'site_language.in' => 'اختر الإنجليزية أو العربية للموقع.',
    ],
    'contact_message' => [
        'first_name.required' => 'أدخل اسمك الأول.',
        'first_name.max' => 'يجب ألا يتجاوز الاسم الأول 100 حرف.',
        'last_name.required' => 'أدخل اسم العائلة.',
        'last_name.max' => 'يجب ألا يتجاوز اسم العائلة 100 حرف.',
        'email.required' => 'أدخل بريدك الإلكتروني لنتمكن من الرد.',
        'email.email' => 'أدخل بريدًا إلكترونيًا صالحًا.',
        'email.max' => 'يجب ألا يتجاوز البريد الإلكتروني 255 حرفًا.',
        'message.required' => 'اكتب رسالتك.',
        'message.min' => 'يجب أن تتكون رسالتك من 10 أحرف على الأقل.',
        'message.max' => 'يجب ألا تتجاوز رسالتك 5000 حرف.',
    ],
    'update_project' => [
        'title.required' => 'اكتب اسماً للمشروع.',
        'title.string' => 'اسم المشروع يجب أن يكون نصاً.',
        'title.max' => 'اسم المشروع يجب ألا يتجاوز 255 حرفاً.',
    ],
];
