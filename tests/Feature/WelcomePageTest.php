<?php

use App\Models\Template;
use App\Models\User;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;
use Illuminate\Support\Arr;

function welcomeLearner(): User
{
    $user = User::factory()->create();
    $user->forceFill(['role' => 'learner', 'status' => 'active'])->save();

    return $user;
}

test('guests see log in and get started links', function () {
    $this->get(route('welcome'))
        ->assertOk()
        ->assertSee('href="'.route('login').'"', false)
        ->assertSee('href="'.route('register').'"', false)
        ->assertSee(__('welcome.nav.log_in'))
        ->assertDontSee('href="'.route('profile.edit').'"', false);
});

test('signed-in users see their avatar menu instead of auth links', function () {
    $learner = welcomeLearner();

    $this->actingAs($learner)
        ->get(route('welcome'))
        ->assertOk()
        ->assertSee('aria-label="'.e($learner->name).'"', false)
        ->assertSee($learner->initials)
        ->assertSee('href="'.route('learner.dashboard').'"', false)
        ->assertSee('href="'.$learner->profileUrl().'"', false)
        ->assertSee('action="'.route('logout').'"', false)
        ->assertSee(__('welcome.hero.continue'))
        ->assertDontSee('href="'.route('login').'"', false)
        ->assertDontSee('href="'.route('register').'"', false);
});

test('the page renders in arabic with rtl direction', function () {
    $this->withSession(['locale' => 'ar'])
        ->get(route('welcome'))
        ->assertOk()
        ->assertSee('<html lang="ar" dir="rtl">', false)
        ->assertSee('تعلّم البرمجة')
        ->assertSee('لماذا تختار Aurie')
        ->assertSee('تحقق من عملي')
        ->assertDontSee('Learn to code')
        ->assertDontSee('Platform Features');
});

test('the page renders in english with ltr direction by default', function () {
    $this->get(route('welcome'))
        ->assertSee('<html lang="en" dir="ltr">', false)
        ->assertSee('Learn to code')
        ->assertSeeInOrder(['Platform Features', 'Your Learning Path', 'Why Choose Aurie', 'Build your first website']);
});

test('every welcome translation key exists in both locales', function () {
    $english = array_keys(Arr::dot(require lang_path('en/welcome.php')));
    $arabic = array_keys(Arr::dot(require lang_path('ar/welcome.php')));

    expect($arabic)->toEqualCanonicalizing($english);
});

test('the page has a mobile menu, a real about section and a language switcher', function () {
    $this->get(route('welcome'))
        ->assertSee('aria-controls="mobile-menu"', false)
        ->assertSee('id="mobile-menu"', false)
        ->assertSee('<section id="about" class="scroll-mt-20 bg-white">', false)
        ->assertSee('href="'.route('language.switch', 'ar').'"', false);
});

test('the page only loads tailwind through vite', function () {
    $this->get(route('welcome'))
        ->assertDontSee('cdn.tailwindcss.com', false);
});

test('stats come from the database', function () {
    $this->seed([TemplateSeeder::class, StageSeeder::class]);

    // Portfolio: intro + 6 stages, landing page: intro + 5 stages.
    $this->get(route('welcome'))
        ->assertViewHas('stats', ['templates' => 2, 'stages' => '6–7', 'assistant_modes' => 3]);
});

test('stats ignore inactive templates', function () {
    $this->seed([TemplateSeeder::class, StageSeeder::class]);
    Template::where('slug', 'landing-page')->update(['is_active' => false]);

    $this->get(route('welcome'))
        ->assertViewHas('stats', ['templates' => 1, 'stages' => '7', 'assistant_modes' => 3]);
});

test('every page uses the same language switcher', function (string $routeName, bool $signedIn) {
    if ($signedIn) {
        $this->actingAs(welcomeLearner());
    }

    $this->get(route($routeName))
        ->assertOk()
        ->assertSee('href="'.route('language.switch', 'en').'"', false)
        ->assertSee('href="'.route('language.switch', 'ar').'"', false)
        ->assertSee('عربي')
        ->assertDontSee('🇸🇦');
})->with([
    'welcome' => ['welcome', false],
    'login' => ['login', false],
    'learner dashboard' => ['learner.dashboard', true],
    'profile' => ['profile.edit', true],
]);

test('the welcome page and dashboard share the same header bar', function () {
    $headerBar = 'class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-6 lg:px-10"';

    $this->get(route('welcome'))
        ->assertSee($headerBar, false)
        ->assertSee('aria-controls="mobile-menu"', false)
        ->assertSee('data-menu-toggle', false)
        ->assertDontSee('x-data', false);

    $this->actingAs(welcomeLearner())
        ->get(route('learner.dashboard'))
        ->assertSee($headerBar, false);
});

test('the last section shows the finished website assembled from its six stages', function () {
    $html = $this->get(route('welcome'))->getContent();

    $ctaSection = (string) str($html)->after('<section id="get-started" class="bg-brand-ivory">')->before('</section>');

    expect($ctaSection)
        ->toContain(__('welcome.cta.heading'))
        ->toContain('aria-label="'.e(__('welcome.cta.preview_label')).'"')
        ->toContain('class="btn-primary')
        ->toContain('href="'.route('register').'"')
        ->toContain('href="'.route('login').'"')
        ->toContain(__('catalog.stages.navbar'))
        ->toContain(__('catalog.stages.footer'))
        ->and(substr_count($ctaSection, 'class="build-block'))->toBe(6)
        ->and(str($html)->after('<section id="get-started"')->before('<footer')->contains('<section'))->toBeFalse();
});

test('the last section stage labels are translated in arabic', function () {
    $this->withSession(['locale' => 'ar'])
        ->get(route('welcome'))
        ->assertSee('ابنِ موقعك الأول')
        ->assertSee('شريط التنقل')
        ->assertSee('تذييل الصفحة');
});

test('signed-in users get a dashboard button in the last section', function () {
    $html = $this->actingAs(welcomeLearner())->get(route('welcome'))->getContent();

    $ctaSection = (string) str($html)->after('<section id="get-started" class="bg-brand-ivory">')->before('</section>');

    expect($ctaSection)
        ->toContain(__('welcome.cta.heading_auth'))
        ->toContain('href="'.route('learner.dashboard').'"')
        ->not->toContain('href="'.route('register').'"');
});

test('the welcome page only uses the brand palette', function () {
    $source = file_get_contents(resource_path('views/welcome.blade.php'));

    $palette = [
        '#502D55', '#935073', '#F6DBC0', '#F8F4E9', '#2A1630', '#3D2143', '#6B3F6E',
        '#2B1730', '#6E5B70', '#ECE4DC', '#FFFFFF',
    ];

    preg_match_all('/#[0-9A-F]{6}\b/i', $source, $hexColors);

    expect(array_diff(array_map('strtoupper', $hexColors[0]), $palette))->toBeEmpty()
        ->and($source)->not->toMatch('/\b(?:text|bg|border|shadow)-(?:gray|slate|purple|black)-/');
});

test('the why aurie section shows the contrast and a proof for each reason', function (string $locale, array $expected) {
    $this->withSession(['locale' => $locale])
        ->get(route('welcome'))
        ->assertSeeInOrder($expected);
})->with([
    'english' => ['en', ['Why Aurie', 'Why Choose Aurie', 'Watching endless tutorial videos', 'Building a real website, stage by stage', 'Starts at Stage 0', 'English', 'العربية', 'Hello, I wrote this!']],
    'arabic' => ['ar', ['لماذا Aurie', 'لماذا تختار Aurie', 'مشاهدة دروس فيديو لا تنتهي', 'بناء موقع حقيقي، مرحلةً بعد مرحلة', 'تبدأ من المرحلة 0', 'English', 'العربية', 'مرحبًا، كتبت هذا بنفسي']],
]);
