<?php

/*
 * رسائل public/js/code-check.js: ما الخطأ وأين هو، بكلمات بسيطة.
 * يملأ السكربت :line و:tag و:word و:suggestion و:value و:property و:name و:example.
 */
return [
    'line' => 'السطر :line',
    'looks_good' => 'رائع، تغييرك يعمل.',
    'look_here' => 'انظر هنا أولاً',

    // HTML
    'html_quote' => 'علامة تنصيص (") ناقصة أو غير متطابقة في الوسم <:tag>. علامات التنصيص تأتي دائماً زوجاً، مثل href="#about".',
    'html_missing_lt' => 'العلامة < ناقصة قبل :tag>. يبدأ الوسم دائماً بالعلامة <، مثل <:tag>.',
    'html_space_after_lt' => 'احذف المسافة في < :tag>. اكتب <:tag> بلا مسافة.',
    'html_unknown_tag_suggest' => 'الوسم <:word> غير موجود في HTML. هل تقصد <:suggestion>؟',
    'html_not_closed' => 'الوسم <:tag> لم يُغلق. أضف </:tag> في المكان الذي ينتهي فيه.',
    'html_extra_close' => 'يوجد هنا </:tag> بدون <:tag> قبله. احذفه، أو أضف <:tag> في المكان الذي يبدأ فيه.',

    // CSS
    'css_missing_colon' => 'النقطتان (:) ناقصتان بين الخاصية وقيمتها. اكتبها هكذا: :example',
    'css_missing_semicolon' => 'الفاصلة المنقوطة (;) ناقصة في نهاية هذا السطر.',
    'css_unknown_property' => 'الحاسوب لا يعرف ":word". تأكد من كتابتها.',
    'css_unknown_property_suggest' => 'الحاسوب لا يعرف ":word". هل تقصد ":suggestion"؟',
    'css_bad_value' => '":value" ليست قيمة يعرفها الحاسوب للخاصية :property.',
    'css_bad_value_suggest' => '":value" ليست قيمة يعرفها الحاسوب للخاصية :property. هل تقصد ":suggestion"؟',
    'css_empty_value' => 'الخاصية :property ليس لها قيمة بعد النقطتين (:).',
    'css_missing_braces' => 'هذا التنسيق يحتاج إلى أقواس معقوفة { } حوله، مثل h1 { color: red; }',
    'css_missing_open' => 'القوس { ناقص بعد اسم ما تنسّقه، مثل h1 {',
    'css_not_closed' => 'القوس { هنا لم يُغلق. أضف } في نهاية القاعدة.',
    'css_extra_brace' => 'يوجد هنا قوس } بدون قوس { قبله.',

    // JavaScript
    'js_no_element_id' => 'الكود يبحث عن id=":name"، لكن لا يوجد عنصر في صفحتك بهذا المعرّف id. تأكد من الاسم، أو أضف id=":name" إلى العنصر في HTML.',
    'js_no_element_selector' => 'الكود يبحث عن ":name"، لكن صفحتك ليس فيها هذا العنصر. تأكد من الاسم، أو أضفه إلى HTML.',
    'js_no_element' => 'الكود يستخدم عنصراً غير موجود في صفحتك، لذلك لم يجد شيئاً. تأكد من الأسماء في الكود وفي HTML.',
    'js_not_defined' => 'الحاسوب لا يعرف الكلمة ":word". تأكد من كتابتها، فالحروف الكبيرة والصغيرة مهمة.',
    'js_not_function' => '":word" ليس أمراً يعرفه الحاسوب. تأكد من كتابته، مثل querySelector أو addEventListener.',
    'js_apostrophe' => 'العلامة \' داخل النص أنهت النص مبكراً. ضع النص بين علامتي تنصيص مزدوجتين بدلاً منها، مثل "I\'m here".',
    'js_quote' => 'علامة تنصيص ناقصة. يبدأ النص وينتهي دائماً بالعلامة نفسها، مثل \'Hi!\' أو "Hi!".',
    'js_syntax' => 'شيء ناقص أو زائد في هذا السطر: علامة تنصيص، أو قوس ( ) أو { }، أو فاصلة.',
    'js_other' => 'توقّف كود JavaScript عند هذا السطر. راجعه بعناية حرفاً حرفاً.',
];
