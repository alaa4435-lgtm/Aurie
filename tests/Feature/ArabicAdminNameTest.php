<?php

it('calls the admin role «المشرف» in every Arabic text', function () {
    foreach (glob(lang_path('ar/*.php')) as $file) {
        expect(file_get_contents($file))->not->toMatch('/مدير|مدراء/u', basename($file));
    }

    expect(__('admin.chip', [], 'ar'))->toBe('المشرف')
        ->and(__('admin.users.roles.admin', [], 'ar'))->toBe('مشرف')
        ->and(__('admin.users.chips.admins', [], 'ar'))->toBe('المشرفون')
        ->and(__('admin_guide.title', [], 'ar'))->toBe('دليل المشرف');
});
