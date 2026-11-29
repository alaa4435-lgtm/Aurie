<?php

use App\Models\ContactMessage;
use App\Models\User;
use Illuminate\Support\Arr;

function validContactMessage(array $overrides = []): array
{
    return array_merge([
        'first_name' => 'Sara',
        'last_name' => 'Ali',
        'email' => 'sara@example.com',
        'message' => 'How long does the portfolio project take?',
    ], $overrides);
}

test('the contact page shows only the contact details that are configured', function () {
    config([
        'app.contact_email' => 'team@aurie.test',
        'app.contact_phone' => '+218 91 234 5678',
        'app.contact_address' => null,
    ]);

    $this->get(route('contact'))
        ->assertOk()
        ->assertSee('href="mailto:team@aurie.test?subject='.rawurlencode(__('contact.email_subject')).'"', false)
        ->assertSee('href="tel:+218912345678"', false)
        ->assertSee(__('contact.phone_label'))
        ->assertDontSee(__('contact.address_label'));
});

test('the contact page hides the details list when nothing is configured', function () {
    config(['app.contact_email' => null, 'app.contact_phone' => null, 'app.contact_address' => null]);

    $this->get(route('contact'))
        ->assertOk()
        ->assertDontSee('mailto:', false)
        ->assertDontSee('<dl', false)
        ->assertSee(__('contact.form_heading'));
});

test('the contact page has a breadcrumb back to home', function () {
    $this->get(route('contact'))
        ->assertSeeInOrder([__('footer.home'), __('contact.contact_title')])
        ->assertSee('aria-current="page" class="text-[#F6DBC0]"', false);
});

test('the contact page links to password reset and the privacy policy', function () {
    $this->get(route('contact'))
        ->assertSee('href="'.route('password.request').'"', false)
        ->assertSee('href="'.route('privacy').'"', false);
});

test('the contact form has visible labels for every field', function () {
    $this->get(route('contact'))
        ->assertSee('action="'.route('contact.store').'"', false)
        ->assertSee('<label for="first_name"', false)
        ->assertSee('<label for="last_name"', false)
        ->assertSee('<label for="email"', false)
        ->assertSee('<label for="message"', false);
});

test('signed-in users get their name and email prefilled', function () {
    $user = User::factory()->create(['name' => 'Mona Salem', 'email' => 'mona@example.com']);

    $this->actingAs($user)
        ->get(route('contact'))
        ->assertSee('value="Mona"', false)
        ->assertSee('value="Salem"', false)
        ->assertSee('value="mona@example.com"', false);
});

test('a guest can send a message', function () {
    $this->post(route('contact.store'), validContactMessage())
        ->assertRedirect(route('contact'))
        ->assertSessionHas('status', 'contact-message-sent');

    expect(ContactMessage::sole())
        ->first_name->toBe('Sara')
        ->email->toBe('sara@example.com')
        ->user_id->toBeNull()
        ->ip_address->not->toBeNull();

    $this->get(route('contact'))->assertSee(__('contact.sent'));
});

test('a signed-in user message is linked to their account', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('contact.store'), validContactMessage());

    expect(ContactMessage::sole()->user_id)->toBe($user->id);
});

test('the contact form validates every field with translated messages', function () {
    $this->post(route('contact.store'), [
        'first_name' => '',
        'last_name' => '',
        'email' => 'not-an-email',
        'message' => 'short',
    ])->assertSessionHasErrors([
        'first_name' => trans('requests.contact_message')['first_name.required'],
        'last_name' => trans('requests.contact_message')['last_name.required'],
        'email' => trans('requests.contact_message')['email.email'],
        'message' => trans('requests.contact_message')['message.min'],
    ]);

    expect(ContactMessage::count())->toBe(0);
});

test('validation errors are shown in arabic', function () {
    $this->withSession(['locale' => 'ar'])
        ->from(route('contact'))
        ->post(route('contact.store'), validContactMessage(['first_name' => '']))
        ->assertSessionHasErrors(['first_name' => 'أدخل اسمك الأول.']);
});

test('honeypot submissions look successful but are not saved', function () {
    $this->post(route('contact.store'), validContactMessage(['website' => 'http://spam.test']))
        ->assertRedirect(route('contact'))
        ->assertSessionHas('status', 'contact-message-sent');

    expect(ContactMessage::count())->toBe(0);
});

test('the contact form is rate limited', function () {
    foreach (range(1, 5) as $attempt) {
        $this->post(route('contact.store'), validContactMessage())->assertRedirect();
    }

    $this->post(route('contact.store'), validContactMessage())->assertTooManyRequests();

    expect(ContactMessage::count())->toBe(5);
});

test('the contact page renders in arabic', function () {
    $this->withSession(['locale' => 'ar'])
        ->get(route('contact'))
        ->assertOk()
        ->assertSee('<html lang="ar" dir="rtl">', false)
        ->assertSee('تواصل معنا')
        ->assertSee('أرسل رسالة');
});

test('the legal tabs and footer link to the contact page', function () {
    $this->get(route('terms'))->assertSee('href="'.route('contact').'"', false);

    $this->get(route('welcome'))->assertSee('href="'.route('contact').'"', false);
});

test('every contact translation key exists in both locales', function () {
    $english = array_keys(Arr::dot(require lang_path('en/contact.php')));
    $arabic = array_keys(Arr::dot(require lang_path('ar/contact.php')));

    expect($arabic)->toEqualCanonicalizing($english);

    $englishRules = array_keys(require lang_path('en/requests.php'));
    $arabicRules = array_keys(require lang_path('ar/requests.php'));

    expect($arabicRules)->toEqualCanonicalizing($englishRules);
});

test('the phone number is listed before the email, like the reference design', function () {
    config(['app.contact_email' => 'team@aurie.test', 'app.contact_phone' => '0915000000']);

    $this->get(route('contact'))
        ->assertSeeInOrder([__('contact.phone_label'), __('contact.email_label')])
        ->assertSee('href="tel:0915000000"', false);
});
