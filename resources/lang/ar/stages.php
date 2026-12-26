<?php

return [
    'stage_guide' => 'دليل المرحلة',
    'objective' => 'الهدف',
    'concepts' => 'المفاهيم',
    'examples' => 'أمثلة',
    'requirements' => 'المطلوب',
    'learning_resources' => 'مصادر التعلّم',
    'stage' => 'مرحلة',
    'current_stage' => 'المرحلة الحالية',
    'completed_stages' => 'المراحل المكتملة',
    'locked' => 'مقفلة',
    'completed' => 'مكتملة',
    'stage_0' => 'مقدمة في تطوير الويب',
    'continue_to_workspace' => 'اذهب لمساحة العمل',
    'stage_completed' => 'اكتملت المرحلة',
    'next_stage' => 'المرحلة القادمه',
    'congratulations' => 'مبروك',
    'all_stages_done' => 'اكتملت كل المراحل',

    // دروس الدليل
    'lesson_number' => 'الدرس :number',
    'lessons' => 'الدروس',
    'code' => 'الكود',
    'what_it_does' => 'ماذا يفعل',
    'use_it' => 'متى تستخدمه',
    'not_shown' => 'لا يظهر في الصفحة',
    'result' => 'النتيجة',
    'before' => 'قبل',
    'after' => 'بعد',
    'line_by_line' => 'سطراً بسطر',
    'how_it_works' => 'كيف يعمل',
    'challenge' => 'تحدٍّ',
    'challenge_todo' => 'لم تجرّبه بعد',
    // An optional lesson (a picture): never counted
    'optional' => 'اختياري',
    'challenge_done' => 'تم',
    'try_it_yourself' => 'جرّبه بنفسك',
    'run' => 'تشغيل',
    'result_updated' => 'تم تحديث النتيجة',
    'try_goal' => [
        'or' => 'أو',
        'css_value' => 'ليس بعد: داخل :selector { } اجعل :property بالقيمة :values.',
        'css_new' => 'ليس بعد: داخل :selector { } اختر قيمة جديدة للخاصية :property.',
        'css_absent' => 'ليس بعد: احذف سطر :property من :selector { }.',
        'text' => 'ليس بعد: اكتب كلماتك أنت في :selector.',
        'text_value' => 'ليس بعد: اكتب :values في :selector.',
        'count' => 'ليس بعد: تحتاج الصفحة إلى :min من :selector على الأقل.',
        'attr_value' => 'ليس بعد: اجعل :attribute بالقيمة :values.',
        'attr_link' => 'ليس بعد: ضع عنوان موقع كاملاً في :attribute، مثل https://example.com.',
        'task' => 'ليس بعد. اقرأ المهمة مرة أخرى: :task',
    ],
    'change_first' => 'غيّر الكود أولاً، ثم اضغط تشغيل.',
    'write_first' => 'اكتب شيئاً أولاً، ثم اضغط تشغيل.',
    'reset' => 'إعادة',
    'copy' => 'نسخ',
    'copied' => 'تم النسخ',

    // مشغّل الدروس (درس في كل شريحة)
    'next' => 'التالي',
    'previous' => 'السابق',
    'slide_of' => 'الشريحة :current من :total',
    'lesson_menu' => 'الدروس',
    'lesson_of' => 'الدرس :current من :total',
    'step_of' => 'الخطوة :current من :total',
    'visited' => 'تمت مشاهدته',
    'lesson_parts' => 'أجزاء هذا الدرس',
    'parts' => [
        'learn' => 'تعلّم',
        'steps' => 'خطوة بخطوة',
        'practice' => 'دورك',
        'full_code' => 'الكود كاملاً',
    ],
    'full_code_lead' => 'كل الخطوات معًا: الكود الذي بنيته للتو وما يعرضه المتصفح.',
    'untitled_page' => 'صفحة بلا عنوان',

    // مشغّل التركيز: فكرة واحدة في كل شاشة، وزر كبير واحد في الأسفل
    'focus' => [
        'close' => 'إغلاق الدليل',
        'progress' => 'تقدّمك في هذا الدليل',
        'start' => 'ابدأ',
        'start_building' => 'ابدأ البناء',
        'continue' => 'متابعة',
        'back' => 'رجوع',
        'skip' => 'تخطَّ الآن',
        'next_lesson' => 'الدرس التالي',
        'lessons_done' => 'أنهيت :done من :total دروس',
        'close_menu' => 'إغلاق قائمة الدروس',
        'try_success' => 'رائع، لقد غيّرت الصفحة.',
        'need_hint' => 'هل تحتاج إلى تلميح؟',
        'more_resources' => 'هل تريد أن تتعلّم المزيد؟',
        'start_text' => ':lessons، في حوالي :minutes دقيقة. فكرة صغيرة واحدة في كل شاشة.',
    ],

    // صفحة دليل المرحلة
    'guide_page' => [
        'part_of' => 'المرحلة :number من :total',
        'before_you_start' => 'قبل أن تبدأ',
        'whole_site' => 'كل مرحلة تبني جزءاً واحداً من موقعك. بعد آخر مرحلة تعمل الأجزاء كلها معاً كموقع كامل.',
        'stage_zero_site' => 'أول صفحة ويب لك',
        'blueprint_label' => 'مكان هذه المرحلة في موقعك',
        'this_stage' => 'هذه المرحلة',
        'lesson_count' => '{1} درس واحد|{2} درسان|[3,10] :count دروس|[11,*] :count درساً',
        'build_next' => 'ما ستبنيه في الخطوة التالية',
        'gate_title' => 'جاهز للبناء',
        'gate_ready' => 'أنهيت الدليل. الآن تبني الخطوة بنفسك.',
        'gate_heading' => 'ابنِ :part',
        'gate_heading_intro' => 'ابنِ صفحتك الأولى',
        'gate_result_label' => 'هكذا ستبدو نتيجتك',
        'gate_progress' => 'جرّبت :done من :total تحديات',
        'gate_open' => 'لا توجد تحديات في هذا الدليل. يمكنك الانتقال مباشرة إلى مساحة العمل.',
        'unlocked' => 'أنهيت الدليل. خطوة البناء مفتوحة الآن.',
        'workspace_soon' => 'مساحة العمل لبناء هذه المرحلة قادمة قريباً.',
        'back_to_roadmap' => 'العودة إلى خريطة المشروع',
        'pending' => 'شرح هذا الجزء لم يجهز بعد. يمكنك الانتقال إلى خطوة البناء.',
        'resource_types' => [
            'docs' => 'توثيق',
            'article' => 'مقال',
            'video' => 'فيديو',
        ],
    ],
    'intro-web-dev' => [
        'title' => 'مقدمة في تطوير الويب',
        'description' => 'تعلم أساسيات HTML وCSS وJavaScript قبل البدء في المشروع.',
    ],

    // مراحل Portfolio
    'navbar' => [
        'title' => 'شريط التنقل',
    ],

    'hero' => [
        'title' => 'القسم الرئيسي',
    ],

    'about' => [
        'title' => 'قسم من نحن',
    ],

    'projects' => [
        'title' => 'المشاريع',
    ],

    'contact' => [
        'title' => 'التواصل',
    ],

    // مراحل Landing Page
    'header' => [
        'title' => 'رأس الصفحة',
    ],

    'features' => [
        'title' => 'المميزات',
    ],

    'cta' => [
        'title' => 'قسم التسجيل',
    ],

    'footer' => [
        'title' => 'تذييل الصفحة',
    ],

    // Ready to build: three short lines per stage, what the learner builds in the workspace
    'checklist' => [
        'intro-web-dev' => [
            'اكتب عنواناً وفقرة في `index.html`',
            'أعطِ العنوان لوناً في `style.css`',
            'غيّر نص العنوان باستخدام `script.js`',
        ],
        'navbar' => [
            'أنشئ قائمة روابط في `index.html`',
            'ضع الشعار والروابط في صف واحد',
            'أضف لون خلفية ولوناً عند المرور',
        ],
        'hero' => [
            'أضف عنواناً وجملة وزراً في `index.html`',
            'اختر مكان النص وأضف مسافة حوله',
            'أعطِ الزر لوناً عند المرور',
        ],
        'landing-page-hero' => [
            'أضف الفائدة الرئيسية وجملة وزراً في `index.html`',
            'أعطِ القسم الرئيسي خلفية، واختر مكان النص',
            'كبّر العنوان واجعل الجملة ضيقة',
        ],
        'about' => [
            'أضف عنواناً وفقرة ومهاراتك في `index.html`',
            'ضع المهارات في صف ينتقل إلى سطر جديد',
            'أعطِ كل مهارة خلفية وزوايا مستديرة',
        ],
        'projects' => [
            'أضف ثلاث بطاقات مشاريع في `index.html`',
            'رتّب البطاقات في شبكة',
            'اجعل البطاقات بارزة وتتغير عند المرور',
        ],
        'contact' => [
            'أضف نموذجاً فيه الاسم والبريد والرسالة في `index.html`',
            'أعطِ كل حقل عنواناً (label)',
            'رتّب الحقول تحت بعضها ونسّقها عند التركيز',
        ],
        'footer' => [
            'أضف تذييلاً فيه روابط في `index.html`',
            'أضف سطر حقوق النشر مع السنة',
            'اكتب السنة الحالية باستخدام `script.js`',
        ],
        'header' => [
            'أضف اسم المنتج والقائمة في `index.html`',
            'ضعهما في صف واحد',
            'اجعل زر التسجيل واضحاً',
        ],
        'features' => [
            'أضف ثلاث بطاقات مزايا في `index.html`',
            'أعطِ البطاقات خلفية وزوايا مستديرة',
            'عمود واحد في الهاتف وثلاثة في الشاشة العريضة',
        ],
        'cta' => [
            'أضف عنواناً ونموذج بريد في `index.html`',
            'أعطِ القسم خلفية داكنة',
            'نسّق الزر عند المرور وعند التركيز',
        ],
    ],

    // Ready to build: the title of the last guide screen, one per part (Stage 0 uses guide_page.gate_heading_intro)
    'gate_headings' => [
        'navbar' => 'ابنِ شريط التنقل',
        'hero' => 'ابنِ القسم الرئيسي',
        'about' => 'ابنِ قسم من أنا',
        'projects' => 'ابنِ قسم المشاريع',
        'contact' => 'ابنِ قسم التواصل',
        'footer' => 'ابنِ تذييل الصفحة',
        'header' => 'ابنِ رأس الصفحة',
        'features' => 'ابنِ قسم المميزات',
        'cta' => 'ابنِ قسم التسجيل',
    ],
];
