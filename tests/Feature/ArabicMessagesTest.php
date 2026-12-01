<?php

use App\Models\User;
use Illuminate\Support\Arr;

/**
 * Keys of one of Laravel's own English language files (validation, passwords, auth, pagination).
 *
 * @return list<string>
 */
function frameworkKeys(string $group): array
{
    $lines = require base_path("vendor/laravel/framework/src/Illuminate/Translation/lang/en/{$group}.php");

    return array_keys(Arr::dot(Arr::except($lines, ['custom', 'attributes'])));
}

it('has every framework message in arabic, so nothing falls back to english', function (string $group) {
    $arabic = require lang_path("ar/{$group}.php");

    foreach (frameworkKeys($group) as $key) {
        expect(Arr::has($arabic, $key))->toBeTrue("ar/{$group}.php is missing {$key}");
    }
})->with(['validation', 'passwords', 'pagination']);

it('has the login failure and throttle messages in arabic', function () {
    foreach (['failed', 'throttle', 'password'] as $key) {
        expect(Lang::hasForLocale("auth.{$key}", 'ar'))->toBeTrue()
            ->and(trans("auth.{$key}", [], 'ar'))->not->toBe(trans("auth.{$key}", [], 'en'));
    }
});

it('names every validated field in arabic', function () {
    foreach (['name', 'first_name', 'last_name', 'email', 'password', 'password_confirmation', 'current_password', 'terms', 'avatar', 'title', 'template_id', 'message'] as $field) {
        expect(trans("validation.attributes.{$field}", [], 'ar'))->not->toBe("validation.attributes.{$field}");
    }
});

it('shows register errors fully in arabic', function () {
    $this->withoutVite()
        ->withSession(['locale' => 'ar'])
        ->from(route('register'))
        ->followingRedirects()
        ->post(route('register'), ['email' => 'not-an-email', 'password' => 'short', 'password_confirmation' => 'other'])
        ->assertSee('حقل الاسم مطلوب.')
        ->assertSee('البريد الإلكتروني يجب أن يكون بريداً إلكترونياً صحيحاً.')
        ->assertSee('تأكيد كلمة المرور غير مطابق.')
        ->assertSee(__('auth.terms_required', [], 'ar'))
        ->assertDontSee('The name field')
        ->assertDontSee('must be a valid email');
});

it('shows a wrong login in arabic', function () {
    $user = User::factory()->create();

    $this->withSession(['locale' => 'ar'])
        ->from(route('login'))
        ->post(route('login'), ['email' => $user->email, 'password' => 'wrong-password'])
        ->assertSessionHasErrors(['email' => 'البريد الإلكتروني أو كلمة المرور غير صحيحة.']);
});

it('shows the password reset messages in arabic', function () {
    $this->withSession(['locale' => 'ar'])
        ->post(route('password.email'), ['email' => 'nobody@example.com'])
        ->assertSessionHasErrors(['email' => 'لا يوجد مستخدم بهذا البريد الإلكتروني.']);
});
