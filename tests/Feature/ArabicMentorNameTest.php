<?php

use Illuminate\Support\Arr;

/**
 * The AI mentor has one Arabic name, «المرشد الذكي». The settings texts are the owner's own and stay as they are.
 */
it('calls the AI mentor by one name in every Arabic text', function () {
    $old = [];

    foreach (glob(lang_path('ar/*.php')) as $file) {
        foreach (Arr::dot([basename($file, '.php') => require $file]) as $key => $text) {
            if (is_string($text) && ! str_starts_with($key, 'admin.settings.') && preg_match('/(ال|لل)مساعد(?!\p{L})|مساعد (ذكي|الذكاء)/u', $text)) {
                $old[] = $key;
            }
        }
    }

    expect($old)->toBe([]);
});
