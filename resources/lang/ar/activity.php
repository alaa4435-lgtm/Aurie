<?php

return [

    // App\ActivityAction::label()
    'actions' => [
        'user_registered' => 'أنشأ حسابًا',
        'user_login' => 'سجّل الدخول',
        'user_login_failed' => 'محاولة دخول فاشلة',
        'user_logout' => 'سجّل الخروج',
        'email_verified' => 'أكّد بريده الإلكتروني',
        'password_reset' => 'غيّر كلمة المرور',
        'project_created' => 'أنشأ مشروعًا',
        'project_deleted' => 'حذف مشروعًا',
        'project_published' => 'نشر موقعًا',
        'project_unpublished' => 'أوقف مشاركة موقع',
        'guide_completed' => 'أكمل شرح مرحلة',
        'stage_completed' => 'أكمل مرحلة',
        'user_suspended' => 'أوقف حساب مستخدم',
        'user_reactivated' => 'أعاد تفعيل حساب مستخدم',
        'user_deleted' => 'حذف حساب مستخدم',
        'guide_updated' => 'عدّل شرح مرحلة',
        'workspace_updated' => 'عدّل مساحة عمل مرحلة',
        'resource_added' => 'أضاف مصدرًا',
        'resource_updated' => 'عدّل مصدرًا',
        'resource_deleted' => 'حذف مصدرًا',
        'settings_updated' => 'غيّر الإعدادات',
        'picture_settings_updated' => 'غيّر إعدادات الصور',
        'picture_added' => 'أضاف صورة',
        'picture_deleted' => 'حذف صورة',
        'profile_updated' => 'حدّث الملف الشخصي',
    ],

    // App\ActivityAction::sentence(): :user did it, :target is the account it was done to
    'sentences' => [
        'user_registered' => ':user أنشأ حسابًا',
        'user_login' => ':user سجّل الدخول',
        'user_login_failed' => 'محاولة دخول فاشلة: :target',
        'user_logout' => ':user سجّل الخروج',
        'email_verified' => ':user أكّد بريده الإلكتروني',
        'password_reset' => ':user غيّر كلمة المرور',
        'project_created' => ':user أنشأ مشروعًا',
        'project_deleted' => ':user حذف مشروعًا',
        'project_published' => ':user نشر موقعًا',
        'project_unpublished' => ':user أوقف مشاركة موقع',
        'guide_completed' => ':user أكمل شرح مرحلة',
        'stage_completed' => ':user أكمل مرحلة',
        'user_suspended' => ':user أوقف حساب :target',
        'user_reactivated' => ':user أعاد تفعيل حساب :target',
        'user_deleted' => ':user حذف حساب :target',
        'guide_updated' => ':user عدّل نص الشرح',
        'workspace_updated' => ':user عدّل مساحة عمل مرحلة',
        'resource_added' => ':user أضاف مصدرًا',
        'resource_updated' => ':user حفظ المصادر',
        'resource_deleted' => ':user حذف مصدرًا',
        'settings_updated' => ':user غيّر الإعدادات',
        'picture_settings_updated' => ':user غيّر إعدادات الصور',
        'picture_added' => ':user أضاف صورة إلى حساب متعلم',
        'picture_deleted' => ':user حذف صورة من حساب متعلم',
        'profile_updated' => ':user حدّث ملفه الشخصي',
    ],

    'portfolio' => [
        'name' => 'موقع شخصي',
        'description' => 'أنشئ موقعك الشخصي لعرض مهاراتك ومشاريعك.',
    ],

    'landing_page' => [
        'name' => 'صفحة تعريفية',
        'description' => 'أنشئ صفحة تعريفية احترافية لمنتج أو خدمة.',
    ],
];
