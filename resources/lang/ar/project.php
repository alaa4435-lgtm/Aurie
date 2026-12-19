<?php

return [
    'back' => 'رجوع',
    'step' => 'الخطوة :current من :total',

    // Index
    'index_title' => 'مشاريعي',
    'index_subtitle' => 'أكمل من حيث توقفت، أو ابدأ مشروعاً جديداً.',
    'new_project' => 'مشروع جديد',
    'continue' => 'متابعة',
    'delete' => 'حذف',
    'confirm_delete' => 'هل أنت متأكد من حذف المشروع؟ لا يمكن التراجع عن هذا الإجراء.',
    'progress' => ':done من :total مراحل',
    'status_completed' => 'مكتمل',
    'status_in_progress' => 'قيد التنفيذ',
    'created_on' => 'بدأ في :date',
    'empty_title' => 'لا توجد مشاريع بعد',
    'empty_text' => 'ابدأ مشروعك الأول واصنع موقعاً حقيقياً خطوة بخطوة.',
    'empty_cta' => 'أنشئ مشروعك الأول',

    // Create
    'create_title' => 'مشروع جديد',
    'create_heading' => 'ماذا تريد أن تبني؟',
    'create_subtitle' => 'اختر نوع المشروع لتبدأ رحلة التعلم الموجّه. كل مشروع مصمم ليعلّمك مهارات أساسية في تطوير الواجهات.',
    'select_project' => 'اختر المشروع',
    'stages_count' => '{0} بلا مراحل|{1} مرحلة واحدة|{2} مرحلتان|[3,10] :count مراحل|[11,*] :count مرحلة',
    'quote' => 'سر التقدم هو أن تبدأ.',
    'quote_author' => 'مارك توين',
    'name_title' => 'سمِّ مشروعك',
    'name_hint' => 'أنت تبني:',
    'name_label' => 'اسم المشروع',
    'default_title' => ':template الخاص بي',
    'cancel' => 'إلغاء',
    'create_project' => 'إنشاء المشروع',

    // Show
    'active_project' => 'المشروع الحالي',
    'roadmap_title' => 'خارطة المشروع',
    'roadmap_subtitle' => 'طريقك لبناء :template. أكمل كل مرحلة لتفتح التي بعدها.',
    'stage_completed' => 'مكتملة',
    'stage_current' => 'المرحلة الحالية',
    'enter_guide' => 'ادخل دليل المرحلة',
    'guide_unavailable' => 'دليل المرحلة سيتوفر قريباً.',
    'time_estimate' => '~:minutes دقيقة',

    // بطاقة "اكتملت المرحلة" تظهر في الخارطة بعد إكمال خطوة البناء
    'stage_done' => [
        'title' => 'اكتملت مرحلة :stage',
        'text' => 'عمل رائع يا :name. مرحلة :next مفتوحة الآن.',
        'progress' => 'تقدّم المشروع',
        'percent' => 'مكتمل :percent%',
        'continue' => 'تابع إلى :next',
        'view_roadmap' => 'عرض خارطة المشروع',
        'dashboard' => 'العودة إلى لوحة التحكم',
        'close' => 'إغلاق',
    ],

    // "Your website is ready" page, after the last stage
    'complete' => [
        'page_title' => 'اكتملت كل المراحل',
        'title' => 'موقعك جاهز',
        'well_done' => 'أحسنت، :name. بنيت هذا الموقع كاملاً بنفسك، جزءاً بعد جزء.',
        'stages' => 'المراحل',
        'lines' => 'الأسطر البرمجية',
        'full_screen' => 'عرض بملء الشاشة',
        'publish' => 'نشر المشروع',
        'toast' => 'موقعك منشور الآن',
        'failed' => 'حدث خطأ. حاول مرة أخرى.',
        'fix_stage' => 'أصلح مرحلة ":stage" أولاً، ثم انشر الموقع.',
        'live' => 'منشور',
        'open' => 'فتح موقعي',
        'dashboard' => 'العودة إلى لوحة التحكم',
        'copy_link' => 'نسخ الرابط',
        'copied' => 'تم النسخ',
        'step' => 'موقعك',
        'ready' => 'جاهز',
        'done' => 'تم',
        'all_done' => '{1} اكتملت المرحلة.|{2} اكتملت المرحلتان.|[3,*] اكتملت كل المراحل (:count).',
        'view' => 'عرض',
    ],

    // Rename (pencil next to the project name)
    'rename' => 'تعديل اسم المشروع',
    'rename_save' => 'حفظ الاسم',
    'rename_cancel' => 'إلغاء',

    // Template cards (new project page)
    'choose_template' => 'اختر :template',
];
