<?php

use App\Models\Deployment;
use App\Models\LearnerPicture;
use App\Models\User;
use App\Services\PictureService;
use App\Support\PictureRewriter;
use App\Support\PictureSettings;
use Database\Seeders\StageBuildSeeder;
use Database\Seeders\StageGuideSeeder;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;

/**
 * "My pictures" (2026-12-23): upload, clean names, checks, re-encoding, the preview and the published site.
 */
beforeEach(function () {
    Storage::fake('local');
    $this->learner = User::factory()->create();
});

function uploadPicture(User $user, UploadedFile $file): TestResponse
{
    return test()->actingAs($user)->postJson(route('pictures.store'), ['picture' => $file]);
}

/** A real JPEG with an EXIF block (GPS-like text) written in by hand. */
function jpegWithExif(string $name, int $width = 400, int $height = 300): UploadedFile
{
    $image = imagecreatetruecolor($width, $height);
    imagefill($image, 0, 0, imagecolorallocate($image, 80, 45, 85));
    ob_start();
    imagejpeg($image);
    $jpeg = (string) ob_get_clean();
    $payload = "Exif\0\0".'GPSLatitude 32.8872 SECRET-LOCATION';
    $app1 = "\xFF\xE1".pack('n', strlen($payload) + 2).$payload;
    $path = tempnam(sys_get_temp_dir(), 'pic');
    file_put_contents($path, substr($jpeg, 0, 2).$app1.substr($jpeg, 2));

    return new UploadedFile($path, $name, 'image/jpeg', null, true);
}

// ───────────────────────── Names ─────────────────────────

it('cleans file names into names a learner can type', function (string $original, string $extension, array $taken, string $expected) {
    expect(app(PictureService::class)->cleanName($original, $extension, $taken))->toBe($expected);
})->with([
    'spaces and capitals' => ['My Sunset Photo.JPEG', 'jpg', [], 'my-sunset-photo.jpg'],
    'symbols collapse' => ['hello__world!!(1).png', 'png', [], 'hello-world-1.png'],
    'real extension wins' => ['cat.png', 'jpg', [], 'cat.jpg'],
    'arabic only' => ['صورة.jpg', 'jpg', [], 'picture-1.jpg'],
    'next free number' => ['صورة.jpg', 'jpg', ['picture-1.jpg'], 'picture-2.jpg'],
    'duplicate' => ['sunset.jpg', 'jpg', ['sunset.jpg', 'sunset-2.jpg'], 'sunset-3.jpg'],
    'starter prefix is reserved' => ['starter-dusk.jpg', 'jpg', [], 'my-starter-dusk.jpg'],
    'only symbols' => ['---.webp', 'webp', [], 'picture-1.webp'],
]);

// ───────────────────────── Upload ─────────────────────────

it('stores a picture re-encoded, without EXIF, under a random file name, and shows its clean name', function () {
    $response = uploadPicture($this->learner, jpegWithExif('Beach Day.jpg'))->assertCreated();

    $picture = LearnerPicture::sole();
    $stored = Storage::disk('local')->get('pictures/'.$picture->path);

    expect($picture->name)->toBe('beach-day.jpg')
        ->and($picture->original_name)->toBe('Beach Day.jpg')
        ->and($picture->path)->toMatch('/^[A-Za-z0-9]{40}\.jpg$/')
        ->and($picture->mime)->toBe('image/jpeg')
        ->and($stored)->not->toContain('SECRET-LOCATION')
        ->and($stored)->not->toContain('Exif')
        ->and($response->json('message'))->toBe('Added as beach-day.jpg')
        ->and($response->json('picture.url'))->toBe(route('pictures.file', $picture->path));
});

it('makes the longest side at most 1920 pixels', function () {
    uploadPicture($this->learner, UploadedFile::fake()->image('wide.png', 3000, 1000))->assertCreated();

    expect(LearnerPicture::sole())->width->toBe(1920)->height->toBe(640);
});

it('refuses files that are not really JPG, PNG or WebP, whatever their name says', function (UploadedFile $file) {
    uploadPicture($this->learner, $file)->assertStatus(422)->assertJson(['message' => __('pictures.errors.wrong_type', ['name' => $file->getClientOriginalName()])]);

    expect(LearnerPicture::count())->toBe(0);
})->with([
    'text named png' => fn () => UploadedFile::fake()->createWithContent('fake.png', 'not a picture'),
    'svg' => fn () => UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
    'gif' => fn () => UploadedFile::fake()->image('moving.gif'),
]);

it('refuses a picture over the size limit with its size in the message', function () {
    $file = UploadedFile::fake()->image('photo.jpg')->size(12 * 1024);

    uploadPicture($this->learner, $file)->assertStatus(422)->assertJson(['message' => 'photo.jpg is 12 MB. The limit is 10 MB.']);
});

it('stops at the picture limit', function () {
    LearnerPicture::factory()->count(15)->for($this->learner)->create();

    uploadPicture($this->learner, UploadedFile::fake()->image('one-more.jpg'))->assertStatus(422)
        ->assertJson(['message' => 'You have 15 pictures. Delete one first.']);
});

it('refuses uploads when the admin turned pictures off', function () {
    PictureSettings::update(false, 10, 15);

    uploadPicture($this->learner, UploadedFile::fake()->image('a.jpg'))->assertForbidden()
        ->assertJson(['message' => __('pictures.errors.off')]);
});

it('gives a second picture with the same name a number', function () {
    uploadPicture($this->learner, UploadedFile::fake()->image('Sunset.jpg'))->assertCreated();
    uploadPicture($this->learner, UploadedFile::fake()->image('sunset.JPG'))->assertCreated();

    expect(LearnerPicture::pluck('name')->sort()->values()->all())->toBe(['sunset-2.jpg', 'sunset.jpg']);
});

it('lets guests and admins not use the learner routes', function () {
    expect($this->postJson(route('pictures.store'), ['picture' => UploadedFile::fake()->image('a.jpg')])->isSuccessful())->toBeFalse();
    expect($this->actingAs(User::factory()->admin()->create())->postJson(route('pictures.store'), ['picture' => UploadedFile::fake()->image('a.jpg')])->isSuccessful())->toBeFalse()
        ->and(LearnerPicture::count())->toBe(0);
});

it('rate limits uploads', function () {
    config(['pictures.uploads_per_minute' => 2]);

    uploadPicture($this->learner, UploadedFile::fake()->image('a.jpg'))->assertCreated();
    uploadPicture($this->learner, UploadedFile::fake()->image('b.jpg'))->assertCreated();
    uploadPicture($this->learner, UploadedFile::fake()->image('c.jpg'))->assertStatus(429)->assertJson(['message' => __('pictures.errors.throttled')]);
});

// ───────────────────────── List, delete, the file ─────────────────────────

it('lists only the learner own pictures and the starter pictures', function () {
    LearnerPicture::factory()->for($this->learner)->create(['name' => 'mine.jpg']);
    LearnerPicture::factory()->create(['name' => 'theirs.jpg']);

    $json = $this->actingAs($this->learner)->getJson(route('pictures.index'))->assertOk()->json();

    expect(collect($json['pictures'])->pluck('name')->all())->toBe(['mine.jpg'])
        ->and(array_keys($json['starters']))->toContain('starter-dusk.jpg');
});

it('lets only the owner delete a picture, and removes its file', function () {
    uploadPicture($this->learner, UploadedFile::fake()->image('a.jpg'))->assertCreated();
    $picture = LearnerPicture::sole();

    $this->actingAs(User::factory()->create())->deleteJson(route('pictures.destroy', $picture))->assertForbidden();
    $this->actingAs($this->learner)->deleteJson(route('pictures.destroy', $picture))->assertOk();

    expect(LearnerPicture::count())->toBe(0)
        ->and(Storage::disk('local')->exists('pictures/'.$picture->path))->toBeFalse();
});

it('sends a picture with its type, a long cache and nosniff, and nothing for an unknown key', function () {
    uploadPicture($this->learner, UploadedFile::fake()->image('a.png'))->assertCreated();
    $picture = LearnerPicture::sole();

    $response = $this->get(route('pictures.file', $picture->path))->assertOk();

    expect($response->headers->get('Content-Type'))->toBe('image/png')
        ->and($response->headers->get('X-Content-Type-Options'))->toBe('nosniff')
        ->and($response->headers->get('Cache-Control'))->toContain('max-age=31536000');

    $this->get('/pictures/file/'.Str::random(40).'.png')->assertNotFound();
    $this->get('/pictures/file/../.env')->assertNotFound();
    // no list of the pictures
    expect($this->get('/pictures/file')->isSuccessful())->toBeFalse();
});

it('keeps the pictures on the private disk, never in public', function () {
    expect(config('pictures.disk'))->toBe('local')
        ->and(config('filesystems.disks.local.root'))->not->toContain('public');
});

// ───────────────────────── Names in the code ─────────────────────────

it('turns bare picture names into addresses and leaves other names alone', function () {
    $map = ['sunset.jpg' => 'https://aurie.test/pictures/file/A.jpg', 'starter-dusk.jpg' => 'https://aurie.test/images/starter/starter-dusk.jpg'];
    $code = <<<'CODE'
        <img src="sunset.jpg" alt="x"><img src='./sunset.jpg'><img src=sunset.jpg><img src="other.jpg">
        <img srcset="sunset.jpg 1x, other.jpg 2x">
        <section style="background-image: url('starter-dusk.jpg')"></section>
        .hero { background: url(sunset.jpg) center / cover; } .x { background: url("https://x.test/sunset.jpg"); }
        CODE;

    $out = PictureRewriter::rewrite($code, $map);

    expect($out)->toContain('<img src="https://aurie.test/pictures/file/A.jpg" alt="x">')
        ->toContain('<img src="https://aurie.test/pictures/file/A.jpg"><img src="https://aurie.test/pictures/file/A.jpg">')
        ->toContain('<img src="other.jpg">')
        ->toContain('srcset="https://aurie.test/pictures/file/A.jpg 1x, other.jpg 2x"')
        ->toContain('url("https://aurie.test/images/starter/starter-dusk.jpg")')
        ->toContain('.hero { background: url("https://aurie.test/pictures/file/A.jpg") center / cover; }')
        ->toContain('url("https://x.test/sunset.jpg")')
        ->and(substr_count($out, "\n"))->toBe(substr_count($code, "\n"));
});

it('does the same in the live preview (JavaScript) as on the server', function () {
    $script = <<<'JS'
        import { rewritePictures } from './public/js/workspace/pictures-rewrite.js';
        const map = { 'sunset.jpg': 'https://aurie.test/p/A.jpg' };
        const code = `<img src="sunset.jpg"><img src=sunset.jpg><img src="other.jpg"><img srcset="sunset.jpg 1x, other.jpg 2x">\n.hero { background: url('./sunset.jpg') }`;
        process.stdout.write(JSON.stringify(rewritePictures(code, map)));
        JS;

    $run = Process::path(base_path())->run(['node', '--input-type=module', '-e', $script]);
    expect($run->successful())->toBeTrue($run->errorOutput());

    $php = PictureRewriter::rewrite("<img src=\"sunset.jpg\"><img src=sunset.jpg><img src=\"other.jpg\"><img srcset=\"sunset.jpg 1x, other.jpg 2x\">\n.hero { background: url('./sunset.jpg') }", ['sunset.jpg' => 'https://aurie.test/p/A.jpg']);

    expect(json_decode($run->output()))->toBe($php);
});

it('shows only the owner pictures and the starter pictures on a published site', function () {
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);
    $owner = workspaceLearner();
    $project = workspaceProjectAtStageZeroBuild($owner);
    $mine = LearnerPicture::factory()->for($owner)->create(['name' => 'sunset.jpg']);
    LearnerPicture::factory()->create(['name' => 'theirs.jpg']);

    $deployment = Deployment::create([
        'project_id' => $project->id,
        'slug' => 'sara-site',
        'html' => '<img src="sunset.jpg"><img src="theirs.jpg"><div style="background:url(starter-dusk.jpg)"></div>',
        'published_at' => now(),
    ]);

    $html = $this->get(route('site.show', $deployment->slug))->assertOk()->getContent();

    expect($html)->toContain('<img src="'.$mine->url().'">')
        ->toContain('<img src="theirs.jpg">')
        ->toContain('url("'.asset('images/starter/starter-dusk.jpg').'")');

    // Deleted: the name stops resolving
    $mine->delete();
    expect($this->get(route('site.show', $deployment->slug))->getContent())->toContain('<img src="sunset.jpg">');
});

it('has six starter gradients, all named starter-…', function () {
    $starters = app(PictureService::class)->starters();
    $gradients = collect($starters)->filter(fn (string $url): bool => ! str_contains($url, '/starter/photos/'));

    // the starter photos (public/images/starter/photos) are listed with them
    expect($gradients)->toHaveCount(6)
        ->and($starters)->toHaveCount(6 + count(glob(public_path('images/starter/photos/starter-*.jpg'))))
        ->and(collect(array_keys($starters))->every(fn (string $name): bool => str_starts_with($name, 'starter-') && str_ends_with($name, '.jpg')))->toBeTrue();
});

// ───────────────────────── Workspace ─────────────────────────

it('puts the pictures icon with its count in the file row, and hides it when pictures are off', function () {
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);
    $this->withoutVite();
    $learner = workspaceLearner();
    $project = workspaceProjectAtStageZeroBuild($learner);
    $step = workspaceStep($project, 'intro-web-dev-build');
    LearnerPicture::factory()->count(3)->for($learner)->create();
    $url = route('workspace.show', [$project, $step->stage]);

    $html = $this->actingAs($learner)->get($url)->getContent();
    $strip = Str::betweenFirst($html, 'role="tablist"', 'data-save-error');
    $config = json_decode(Str::betweenFirst($html, '<script type="application/json" id="workspace-config">', '</script>'), true);

    expect($strip)->toContain('aria-label="'.__('pictures.button').'"')
        ->toContain('data-pictures-count>3</span>')
        ->and($html)->toContain('data-pictures-add')
        ->toContain('title="'.e(__('pictures.upload').' · '.__('pictures.limits', ['max' => 10])).'"')
        ->toContain(e(__('pictures.drop')))
        ->and($config['pictures']['own'])->toHaveCount(3)
        // the 6 starter backgrounds and the starter photos
        ->and($config['pictures']['starters'])->toHaveCount(6 + count(glob(public_path('images/starter/photos/starter-*.jpg'))))
        ->and($config['pictures']['maxMb'])->toBe(10);

    PictureSettings::update(false, 10, 15);
    $off = $this->actingAs($learner)->get($url)->getContent();
    expect($off)->not->toContain('data-pictures-toggle')->not->toContain('data-pictures-panel');
});

it('has every picture text in english and arabic, with no please, successfully or !', function () {
    $flatten = fn (array $lines): array => collect($lines)->dot()->all();
    $en = $flatten(trans('pictures', [], 'en'));
    $ar = $flatten(trans('pictures', [], 'ar'));

    expect(array_keys($ar))->toBe(array_keys($en));
    foreach ($en as $text) {
        expect(Str::lower($text))->not->toContain('please')->not->toContain('successfully')->not->toContain('!');
    }

    expect(__('privacy.privacy_sections'))->toBeArray()
        ->and(json_encode(trans('privacy', [], 'en')))->toContain('pictures you upload are stored on our server');
});

/**
 * Opens a workspace of a template part, every step before it finished.
 *
 * @return array{0: string, 1: array<string, mixed>} the page and its config
 */
function picturesWorkspaceOf(User $learner, string $template, string $part): array
{
    $parts = ['portfolio' => ['navbar', 'hero', 'about', 'projects', 'contact', 'footer'], 'landing-page' => ['header', 'hero', 'features', 'cta', 'footer']][$template];
    $project = workspaceProject($learner, $template);
    $slugs = ['intro-web-dev-guide', 'intro-web-dev-build'];
    foreach ($parts as $each) {
        if ($each === $part) {
            $slugs[] = "{$each}-guide";
            break;
        }
        array_push($slugs, "{$each}-guide", "{$each}-build");
    }
    foreach ($slugs as $slug) {
        finishStep(workspaceStep($project, $slug));
    }
    $html = test()->actingAs($learner)->get(route('workspace.show', [$project, workspaceStep($project, "{$part}-build")->stage]))->assertOk()->getContent();

    return [$html, json_decode(Str::betweenFirst($html, '<script type="application/json" id="workspace-config">', '</script>'), true)];
}

it('has no picture button, panel or drop in the navbar, header and footer workspaces', function (string $template, string $part) {
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);
    $this->withoutVite();

    [$html, $config] = picturesWorkspaceOf(workspaceLearner(), $template, $part);

    expect($config['pictures']['enabled'])->toBeFalse()
        ->and($html)->not->toContain('data-pictures-toggle')
        ->not->toContain('id="ws-pictures"')
        ->not->toContain('data-pictures-drop');
})->with([['portfolio', 'navbar'], ['portfolio', 'footer'], ['landing-page', 'header'], ['landing-page', 'footer']]);

it('keeps the picture button in the other section workspaces', function (string $template, string $part) {
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);
    $this->withoutVite();

    [$html, $config] = picturesWorkspaceOf(workspaceLearner(), $template, $part);

    expect($config['pictures']['enabled'])->toBeTrue()
        ->and($html)->toContain('data-pictures-toggle')
        ->toContain('data-pictures-drop');
})->with([['portfolio', 'hero'], ['landing-page', 'features']]);

it('gives the picture tiles their address only when the panel is open', function () {
    $script = file_get_contents(public_path('js/workspace/pictures.js'));
    $tiles = Str::between($script, 'all().forEach((picture) => {', 'grid.append(tile);');
    $load = Str::betweenFirst($script, 'function loadTiles() {', "\n    }\n");

    // The tile keeps the address aside, so a closed panel never downloads its pictures
    expect($tiles)->toContain('image.dataset.src = picture.url')
        ->not->toContain('src: picture.url')
        ->and($load)->toContain('if (isOpen()) {')
        ->toContain('picture.src = picture.dataset.src')
        // on opening, and when the tiles are drawn again while it is open (upload, delete, select)
        ->and(substr_count($script, 'loadTiles();'))->toBe(2);
});
