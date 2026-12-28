<?php

use App\Models\Stage;
use App\Models\User;
use App\Support\AdminGuide;
use App\Support\UserGuide;
use Database\Seeders\StageBuildSeeder;
use Database\Seeders\StageGuideSeeder;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->withoutVite();
    $this->admin = User::factory()->admin()->create();
    $this->learner = User::factory()->create();
});

it('shows admins their guide with every section, step and answer', function (string $locale) {
    $html = $this->actingAs($this->admin)->withSession(['locale' => $locale])->get(route('admin.guide'))->assertOk()
        ->assertSee('<title>'.__('admin_guide.title', [], $locale).' · Aurie</title>', false)
        ->assertSee('data-breadcrumb-origin="dashboard"', false)
        ->assertDontSee('class="legal-nav__tab"', false)
        ->getContent();

    foreach (__('admin_guide.sections', [], $locale) as $section) {
        expect($html)->toContain(e($section['heading']));

        foreach ($section['steps'] ?? [] as $step) {
            expect($html)->toContain((string) UserGuide::text($step['text']));
        }

        foreach ($section['faq'] ?? [] as $item) {
            expect($html)->toContain(e($item['q']))->toContain(e($item['a']));
        }
    }
})->with(['en', 'ar']);

it('keeps the admin guide and its pictures from learners and visitors', function () {
    $pages = [route('admin.guide'), route('admin.guide.picture', 'overview-cards-en')];

    foreach ($pages as $page) {
        $this->get($page)->assertRedirect(route('login'));
    }

    foreach ($pages as $page) {
        $this->actingAs($this->learner)->get($page)->assertForbidden();
    }

    $this->actingAs($this->admin)->get($pages[1])->assertOk()->assertHeader('Content-Type', 'image/webp');
    $this->get(route('admin.guide.picture', 'no-such-picture'))->assertNotFound();

    expect(glob(public_path('images/admin-guide*')))->toBe([]);
});

it('sends an admin from the user guide and its help sheet to the admin guide', function () {
    foreach ([route('guide'), route('guide', ['from' => 'dashboard']), route('help-sheet')] as $page) {
        $this->actingAs($this->admin)->get($page)->assertRedirect(route('admin.guide'));
    }

    $this->actingAs($this->learner)->get(route('guide'))->assertOk()->assertSee(__('guide.title'));
    $this->actingAs($this->learner)->get(route('help-sheet'))->assertOk();
});

it('links admins to the admin guide only', function (string $routeName, bool $hasHelp) {
    $html = $this->actingAs($this->admin)->get(route($routeName))->assertOk()->getContent();

    expect($html)->toContain('href="'.route('admin.guide').'"')
        ->not->toContain('href="'.route('guide').'"')
        ->not->toContain('href="'.route('guide').'?')
        ->not->toContain('data-help-sheet-url')
        ->and(substr_count($html, 'data-admin-help'))->toBe($hasHelp ? 1 : 0);
})->with([
    ['admin.dashboard', true], ['admin.content.index', true], ['admin.settings.edit', true], ['profile.edit', true],
    ['welcome', true], ['terms', false], ['contact', false], ['admin.guide', false],
]);

it('has no link to the user guide in the preview of a lesson', function () {
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);
    $stage = Stage::query()->where('slug', 'navbar-guide')->firstOrFail();
    $html = $this->actingAs($this->admin)->get(route('admin.content.preview', $stage))->assertOk()->getContent();

    expect($html)->toContain(route('admin.content.edit', $stage))->not->toContain('href="'.route('guide').'"')->not->toContain('href="'.route('guide').'?')->not->toContain('data-help-sheet-url');
});

it('never shows learners and visitors a link to the admin guide', function (string $routeName, bool $isLearner) {
    if ($isLearner) {
        $this->actingAs($this->learner);
    }

    $html = $this->get(route($routeName))->assertOk()->getContent();

    expect($html)->toContain('href="'.route('guide'))->not->toContain('admin/guide');
})->with([['welcome', false], ['terms', false], ['guide', false], ['welcome', true], ['guide', true], ['projects.index', true], ['profile.edit', true]]);

it('has a picture, a place and a description for every step', function (string $locale) {
    app()->setLocale($locale);
    $steps = AdminGuide::sections()->flatMap(fn (array $section): array => $section['steps'] ?? []);
    $places = AdminGuide::places($locale);

    expect($steps->keys()->sort()->values()->all())->toBe(collect($places)->keys()->sort()->values()->all());

    foreach ($steps as $key => $step) {
        expect($step['picture'])->not->toBeNull($key)
            ->and(filesize(AdminGuide::picturePath("{$key}-{$locale}")))->toBeLessThanOrEqual(150_000)
            ->and($step['alt'])->not->toBeEmpty()
            ->and($step['picture']['boxes'])->toHaveCount(count($places[$key]))
            ->and(count($step['legend'] ?? []))->toBe($step['picture']['marked'] ? count($places[$key]) : 0)
            ->and(preg_match_all('/[.؟?](?=[»"]?(?:\s|$))/u', Str::of($step['text'])->replace(['?"', '؟»', '«?»'], '')->toString()))->toBeLessThanOrEqual(2, $key);

        foreach ($places[$key] as [$x, $y, $width, $height]) {
            expect(min($x, $y))->toBeGreaterThanOrEqual(0)->and(max($x + $width, $y + $height))->toBeLessThanOrEqual(100);
        }
    }
})->with(['en', 'ar']);

it('is the same guide in both languages, with no picture left over', function () {
    $keys = fn (string $locale): array => array_keys(Arr::dot(require lang_path("{$locale}/admin_guide.php")));
    $wanted = collect(['en', 'ar'])->crossJoin(array_keys(AdminGuide::places('en')))->map(fn (array $pair): string => "{$pair[1]}-{$pair[0]}.webp");

    expect($keys('ar'))->toBe($keys('en'))
        ->and(array_map(count(...), AdminGuide::places('ar')))->toBe(array_map(count(...), AdminGuide::places('en')))
        ->and(collect(glob(resource_path('guide/admin/*.webp')))->map(basename(...))->sort()->values()->all())->toBe($wanted->sort()->values()->all());
});

it('names the buttons as the admin area shows them', function (string $locale) {
    $text = json_encode(__('admin_guide.sections', [], $locale), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $names = ['users.suspend', 'users.reactivate', 'users.delete', 'activity.date', 'save_all', 'workspace.restore', 'content.lessons.reset', 'content.lessons.add_lesson',
        'content.lessons.full_code', 'content.lessons.mode_locked', 'content.lessons.mode_unlocked', 'content.lessons.preview', 'workspace.checks_title', 'workspace.added.add',
        'workspace.added.required', 'workspace.starter', 'content.add_resource', 'messages.reply', 'messages.mark_read', 'settings.save', 'settings.pictures_save',
        'users.not_verified', 'activity.ranges.custom', 'content.lessons.edited', 'content.lessons.preview'];

    foreach ($names as $name) {
        expect($text)->toContain(__('admin.'.$name, [], $locale));
    }
})->with(['en', 'ar']);
