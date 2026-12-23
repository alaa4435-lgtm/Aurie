<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;

/**
 * Edit profile: the cover and profile picture menus (Upload / Remove) that replaced the two "Remove current ..." checkboxes.
 */
function menuLearner(array $attributes = []): User
{
    return User::factory()->create(['role' => 'learner', ...$attributes]);
}

it('shows a menu with Upload and Remove when a cover and a picture exist', function () {
    $sara = menuLearner(['cover' => 'covers/c.jpg', 'avatar' => 'avatars/a.jpg']);

    $this->actingAs($sara)->get(route('profile.edit'))->assertOk()
        ->assertSee('aria-controls="cover-menu"', false)
        ->assertSee('aria-controls="avatar-menu"', false)
        ->assertSee('aria-haspopup="menu" aria-expanded="false"', false)
        ->assertSee(__('profile.upload_cover'))
        ->assertSee(__('profile.remove_cover'))
        ->assertSee(__('profile.upload_picture'))
        ->assertSee(__('profile.remove_picture'))
        ->assertSee('name="remove_cover" value="0" data-picture-remove-field', false)
        ->assertSee('name="remove_avatar" value="0" data-picture-remove-field', false)
        ->assertSee(__('profile.cover_removed'))
        ->assertSee(__('profile.picture_removed'))
        ->assertDontSee('type="checkbox" name="remove_cover"', false)
        ->assertDontSee('type="checkbox" name="remove_avatar"', false)
        ->assertDontSee(__('profile.avatar_remove'));
});

it('hides Remove and the menu when there is no cover or picture: the camera opens the file chooser', function () {
    $sara = menuLearner(['cover' => null, 'avatar' => null]);

    $this->actingAs($sara)->get(route('profile.edit'))->assertOk()
        ->assertSee('<label for="cover"', false)
        ->assertSee('<label for="avatar"', false)
        ->assertDontSee('data-picture-menu-button', false)
        ->assertDontSee(__('profile.remove_cover'))
        ->assertDontSee(__('profile.remove_picture'))
        ->assertDontSee('name="remove_cover"', false)
        ->assertDontSee('name="remove_avatar"', false);
});

it('removes the cover and the picture through the same fields on save, and keeps them when the field is 0', function () {
    Storage::fake('public');
    Storage::disk('public')->put('covers/c.jpg', 'x');
    Storage::disk('public')->put('avatars/a.jpg', 'x');
    $sara = menuLearner(['cover' => 'covers/c.jpg', 'avatar' => 'avatars/a.jpg']);
    $base = ['name' => $sara->name, 'email' => $sara->email];

    // Undo puts the hidden fields back to 0: nothing is removed
    $this->actingAs($sara)->patch(route('profile.update'), [...$base, 'remove_cover' => '0', 'remove_avatar' => '0'])->assertSessionHasNoErrors();
    expect($sara->fresh()->only('cover', 'avatar'))->toBe(['cover' => 'covers/c.jpg', 'avatar' => 'avatars/a.jpg']);

    $this->actingAs($sara)->patch(route('profile.update'), [...$base, 'remove_cover' => '1', 'remove_avatar' => '1'])->assertSessionHasNoErrors();
    Storage::disk('public')->assertMissing(['covers/c.jpg', 'avatars/a.jpg']);
    expect($sara->fresh()->only('cover', 'avatar'))->toBe(['cover' => null, 'avatar' => null]);
});

it('uploads a new cover when Upload is chosen after Remove (the removal is cancelled)', function () {
    Storage::fake('public');
    Storage::disk('public')->put('covers/old.jpg', 'x');
    $sara = menuLearner(['cover' => 'covers/old.jpg']);

    $this->actingAs($sara)->patch(route('profile.update'), [
        'name' => $sara->name, 'email' => $sara->email, 'remove_cover' => '0', 'cover' => UploadedFile::fake()->image('new.jpg'),
    ])->assertSessionHasNoErrors();

    expect($sara->fresh()->cover)->toStartWith('covers/')->not->toBe('covers/old.jpg');
    Storage::disk('public')->assertMissing('covers/old.jpg');
});

it('runs the menu in the browser script: Remove shows the fallback, Undo restores, Upload after Remove cancels', function () {
    $script = <<<'JS'
        const { createRemoval, wirePicture } = await import('./public/js/picture-menu.js');

        // A tiny fake DOM: just what wirePicture touches
        const listeners = new Map();
        const el = (extra = {}) => {
            const classes = new Set(extra.classes ?? []);
            const own = [];
            const node = {
                value: '', innerHTML: '', className: '', dataset: {}, attrs: {}, files: [],
                classList: { add: (c) => classes.add(c), remove: (c) => classes.delete(c), contains: (c) => classes.has(c) },
                setAttribute(k, v) { this.attrs[k] = v; }, focus() {}, click() { this.clicked = true; },
                contains: () => false, querySelector: () => null, querySelectorAll: () => [],
                replaceChildren(child) { this.innerHTML = '<img src="' + child.src + '">'; },
                addEventListener(type, fn) { own.push([type, fn]); listeners.set(node, own); },
                fire(type, event = {}) { own.filter(([t]) => t === type).forEach(([, fn]) => fn({ target: node, preventDefault() {}, ...event })); },
                ...extra,
            };
            return node;
        };
        globalThis.document = { addEventListener() {}, activeElement: null, createElement: () => ({}) };
        globalThis.URL.createObjectURL = (file) => 'blob:' + file.name;

        const input = el(); const field = el({ value: '0' }); const line = el({ classes: ['hidden'] });
        const preview = el({ innerHTML: '<img src="cover.jpg">', className: 'h-28 bg-[#2A1630]', dataset: { fallbackClass: 'h-28 bg-gradient-to-r', fallbackHtml: '' } });
        const upload = el(); const remove = el(); const undo = el();
        const menu = el({ classes: ['hidden'], querySelector: (s) => ({ '[data-picture-upload]': upload, '[data-picture-remove]': remove })[s] ?? null });
        const trigger = el();
        line.querySelector = (s) => (s === '[data-picture-undo]' ? undo : null);
        const root = { querySelector: (s) => ({
            '[data-picture-input]': input, '[data-picture-preview]': preview, '[data-picture-menu-button]': trigger,
            '[data-picture-menu]': menu, '[data-picture-remove-field]': field, '[data-picture-removed]': line,
        })[s] ?? null };

        wirePicture(root);
        const out = {};
        trigger.fire('click');
        out.opened = !menu.classList.contains('hidden') && trigger.attrs['aria-expanded'] === 'true';

        remove.fire('click');
        out.afterRemove = { field: field.value, line: !line.classList.contains('hidden'), html: preview.innerHTML, cls: preview.className };

        undo.fire('click');
        out.afterUndo = { field: field.value, line: !line.classList.contains('hidden'), html: preview.innerHTML, cls: preview.className };

        remove.fire('click');
        upload.fire('click');
        out.uploadOpensChooser = input.clicked === true;
        input.files = [{ name: 'new.png' }];
        input.fire('change');
        out.afterUpload = { field: field.value, line: !line.classList.contains('hidden'), html: preview.innerHTML };

        // Undo after an upload does not bring the old picture back over the new one
        undo.fire('click');
        out.undoAfterUpload = preview.innerHTML;

        const r = createRemoval({ field: el({ value: '0' }), line: el({ classes: ['hidden'] }), showFallback() {}, restore() {} });
        r.remove(); const removed = r.isRemoved(); r.undo();
        out.createRemoval = [removed, r.isRemoved()];
        process.stdout.write(JSON.stringify(out));
        JS;

    $run = Process::path(base_path())->run(['node', '--input-type=module', '-e', $script]);
    expect($run->successful())->toBeTrue($run->errorOutput());
    $result = json_decode($run->output(), true);

    expect($result['opened'])->toBeTrue()
        ->and($result['afterRemove'])->toBe(['field' => '1', 'line' => true, 'html' => '', 'cls' => 'h-28 bg-gradient-to-r'])
        ->and($result['afterUndo'])->toBe(['field' => '0', 'line' => false, 'html' => '<img src="cover.jpg">', 'cls' => 'h-28 bg-[#2A1630]'])
        ->and($result['uploadOpensChooser'])->toBeTrue()
        ->and($result['afterUpload'])->toBe(['field' => '0', 'line' => false, 'html' => '<img src="blob:new.png">'])
        ->and($result['undoAfterUpload'])->toBe('<img src="blob:new.png">')
        ->and($result['createRemoval'])->toBe([true, false]);
});

it('has the menu texts in English and Arabic', function (string $key) {
    app()->setLocale('ar');
    $ar = __("profile.$key");
    app()->setLocale('en');

    expect(__("profile.$key"))->not->toBe("profile.$key")->and($ar)->not->toBe("profile.$key")->not->toBe(__("profile.$key"));
})->with(['upload_cover', 'remove_cover', 'cover_removed', 'upload_picture', 'remove_picture', 'picture_removed', 'undo']);
