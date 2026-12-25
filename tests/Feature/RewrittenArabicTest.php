<?php

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Lang;

/**
 * The interface texts the owner rewrote in Arabic (2026-12-25): each still has its English text and its
 * placeholders, and the dialect and stiff words they replaced do not come back.
 */
const REWRITTEN_ARABIC_KEYS = [
    'activity.landing_page.name',
    'activity.landing_page.description',
    'auth.already_have_account',
    'auth.dont_have_account',
    'auth.forgot_password_description',
    'auth.or_continue_with',
    'auth.reset_password_description',
    'auth.verify_email_description',
    'auth.verify_email_resend_description',
    'auth.back_to_home',
    'auth.google_failed',
    'auth.terms_agreement',
    'auth.account_suspended',
    'auth.terms_required',
    'auth.throttle',
    'catalog.templates.landing-page.name',
    'catalog.templates.landing-page.description',
    'code_check.looks_good',
    'code_check.js_no_element_id',
    'dashboard.landing_page',
    'dashboard.you_are_logged_in',
    'dashboard.no_projects',
    'dashboard.empty',
    'dashboard.project_deleted',
    'messages.welcome',
    'messages.get_started',
    'messages.success',
    'messages.loading',
    'messages.no_data',
    'messages.are_you_sure',
    'passwords.throttled',
    'profile.errors.uploaded',
    'profile.greeting',
    'profile.flash.verification-link-sent',
    'profile.resend_link',
    'profile.delete_text',
    'stages.stage_completed',
    'stages.congratulations',
    'stages.all_stages_done',
    'stages.focus.try_success',
    'stages.focus.need_hint',
    'terms.terms_title',
    'validation.password.uncompromised',
    'welcome.features.guides.text',
    'welcome.features.assistant.text',
    'welcome.features.templates.text',
    'welcome.how.pick.text',
    'welcome.about.points.practice.text',
    'welcome.about.points.practice.detail',
    'welcome.cta.text',
    'workspace.no_selection',
    'workspace.validation_passed',
    'workspace.validation_failed',
    'workspace.need_help',
    'workspace.tabs_label',
    'workspace.tab_passed',
    'workspace.editor_label',
    'workspace.reset_confirm',
    'workspace.checks_title',
    'workspace.no_checks',
    'workspace.tabs_passed',
    'workspace.complete_hint',
    'workspace.completed_flash',
    'workspace.code_too_large',
    'guide.sections.0.steps.account-form.text',
    'stages.full_code_lead',
];

const REMOVED_ARABIC_WORDS = ['حنبعت', 'بيك', 'عندكش', 'هبوط', 'يرجى', 'بنجاح'];

/**
 * @return list<string> the different :placeholders of a text, sorted
 */
function placeholdersOf(string $text): array
{
    preg_match_all('/:[a-z_]+/', $text, $matches);

    return collect($matches[0])->unique()->sort()->values()->all();
}

it('has every rewritten text in both languages, with the same placeholders', function (string $key) {
    expect(Lang::hasForLocale($key, 'ar'))->toBeTrue("ar is missing {$key}")
        ->and(Lang::hasForLocale($key, 'en'))->toBeTrue("en is missing {$key}");

    $arabic = trans($key, [], 'ar');

    expect($arabic)->toBeString()->not->toBe('')
        ->and(placeholdersOf($arabic))->toBe(placeholdersOf(trans($key, [], 'en')), $key);
})->with(REWRITTEN_ARABIC_KEYS);

it('has no dialect or stiff word left in the arabic interface', function () {
    foreach (File::allFiles(lang_path('ar')) as $file) {
        foreach (array_filter(Arr::dot(require $file->getPathname()), 'is_string') as $key => $text) {
            foreach (REMOVED_ARABIC_WORDS as $word) {
                expect(str_contains($text, $word))->toBeFalse("{$file->getFilename()} {$key} still says {$word}");
            }
        }
    }
});
