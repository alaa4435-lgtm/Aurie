<?php

use Database\Seeders\StageBuildSeeder;
use Database\Seeders\StageGuideSeeder;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;

/**
 * The drop layer over the code (2026-12-23): only while a real file is dragged in, never stuck, refuses non-pictures.
 * The scenario runs the real public/js/workspace/drop-overlay.js in Node with fake drag events.
 */
function dropOverlayScenario(): array
{
    $script = <<<'JS'
        import { createDropOverlay, isFileDrag, dragKind, isPictureFile } from './public/js/workspace/drop-overlay.js';

        class Drag extends Event {
            constructor(type, { types = [], items = [], files = [], relatedTarget = undefined, key } = {}) {
                super(type, { cancelable: true });
                this.dataTransfer = { types, items, files, dropEffect: 'none' };
                this.relatedTarget = relatedTarget;
                if (key) { this.key = key; }
            }
        }
        const classes = new Set();
        const overlay = { dataset: {}, classList: { add: (c) => classes.add(c), remove: (c) => classes.delete(c), contains: (c) => classes.has(c) } };
        const text = { textContent: '' };
        const win = new EventTarget();
        const uploaded = [];
        const refused = [];
        let inZone = true;
        const layer = createDropOverlay({
            win, overlay, text, isZone: () => inZone,
            labels: { drop: 'Drop the picture to add it', notPicture: 'This file is not a picture' },
            onPicture: (file) => uploaded.push(file.name), onRefused: (file) => refused.push(file.name),
        });

        const picture = { types: ['Files'], items: [{ kind: 'file', type: 'image/png' }] };
        const pdf = { types: ['Files'], items: [{ kind: 'file', type: 'application/pdf' }] };
        const textDrag = { types: ['text/plain', 'text/html'], items: [{ kind: 'string', type: 'text/plain' }] };
        const out = {};

        out.idle = layer.isShown();
        win.dispatchEvent(new Drag('dragenter', textDrag));
        win.dispatchEvent(new Drag('dragover', textDrag));
        out.text = layer.isShown();

        // A file: enter the page, then move between two child elements (enter before leave): no flicker
        win.dispatchEvent(new Drag('dragenter', picture));
        win.dispatchEvent(new Drag('dragenter', picture));
        win.dispatchEvent(new Drag('dragleave', { ...picture, relatedTarget: {} }));
        out.file = layer.isShown();
        out.fileText = text.textContent;
        win.dispatchEvent(new Drag('dragleave', { ...picture, relatedTarget: null }));
        out.leftWindow = layer.isShown();

        for (const [name, event] of [['dragend', new Drag('dragend', picture)], ['blur', new Event('blur')], ['escape', new Drag('keydown', { key: 'Escape' })]]) {
            win.dispatchEvent(new Drag('dragenter', picture));
            win.dispatchEvent(event);
            out[name] = layer.isShown();
        }

        win.dispatchEvent(new Drag('dragenter', pdf));
        out.pdfText = text.textContent;
        out.pdfState = overlay.dataset.state;
        win.dispatchEvent(new Drag('drop', { ...pdf, files: [{ name: 'cv.pdf', type: 'application/pdf' }] }));
        out.afterPdfDrop = layer.isShown();

        win.dispatchEvent(new Drag('dragenter', picture));
        const drop = new Drag('drop', { ...picture, files: [{ name: 'sunset.png', type: 'image/png' }] });
        win.dispatchEvent(drop);
        out.afterDrop = layer.isShown();
        out.dropPrevented = drop.defaultPrevented;

        inZone = false;
        win.dispatchEvent(new Drag('dragenter', picture));
        win.dispatchEvent(new Drag('drop', { ...picture, files: [{ name: 'elsewhere.png', type: 'image/png' }] }));

        out.uploaded = uploaded;
        out.refused = refused;
        out.helpers = [
            isFileDrag({ dataTransfer: { types: ['Files'] } }), isFileDrag({ dataTransfer: { types: ['text/plain'] } }), isFileDrag({}),
            dragKind({ items: [{ kind: 'file', type: 'image/webp' }] }), dragKind({ items: [{ kind: 'file', type: 'text/csv' }] }), dragKind({ items: [{ kind: 'file', type: '' }] }),
            isPictureFile({ name: 'a.JPG', type: '' }), isPictureFile({ name: 'a.gif', type: 'image/gif' }), isPictureFile({ name: 'x.svg', type: 'image/svg+xml' }),
        ];
        process.stdout.write(JSON.stringify(out));
        JS;

    $run = Process::path(base_path())->run(['node', '--input-type=module', '-e', $script]);
    expect($run->successful())->toBeTrue($run->errorOutput());

    return json_decode($run->output(), true);
}

it('shows the layer only while a real file is dragged in, never for text or code', function () {
    $result = dropOverlayScenario();

    expect($result['idle'])->toBeFalse()
        ->and($result['text'])->toBeFalse()
        ->and($result['file'])->toBeTrue()
        ->and($result['fileText'])->toBe('Drop the picture to add it')
        ->and($result['helpers'])->toBe([true, false, false, 'picture', 'other', 'unknown', true, false, false]);
});

it('never leaves the layer stuck: leaving the window, dragend, blur, Esc and drop all hide it', function () {
    $result = dropOverlayScenario();

    expect($result['leftWindow'])->toBeFalse()
        ->and($result['dragend'])->toBeFalse()
        ->and($result['blur'])->toBeFalse()
        ->and($result['escape'])->toBeFalse()
        ->and($result['afterDrop'])->toBeFalse()
        ->and($result['dropPrevented'])->toBeTrue();
});

it('says "This file is not a picture" and refuses such a drop; a drop outside the code adds nothing', function () {
    $result = dropOverlayScenario();

    expect($result['pdfText'])->toBe('This file is not a picture')
        ->and($result['pdfState'])->toBe('refused')
        ->and($result['afterPdfDrop'])->toBeFalse()
        ->and($result['refused'])->toBe(['cv.pdf'])
        ->and($result['uploaded'])->toBe(['sunset.png']);
});

it('renders the layer hidden, with its icon and text, and a style the hidden class always beats', function (string $locale) {
    $this->withoutVite();
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);
    $learner = workspaceLearner();
    $project = workspaceProjectAtStageZeroBuild($learner);
    $step = workspaceStep($project, 'intro-web-dev-build');

    $html = $this->actingAs($learner)->withSession(['locale' => $locale])->get(route('workspace.show', [$project, $step->stage]))->getContent();
    $layer = Str::betweenFirst($html, '<div class="ws-drop hidden" aria-hidden="true" data-pictures-drop>', '</span>');
    $config = json_decode(Str::betweenFirst($html, '<script type="application/json" id="workspace-config">', '</script>'), true);

    expect($layer)->toContain('data-drop-icon')
        ->toContain('data-pictures-drop-text>'.e(__('pictures.drop', [], $locale)))
        ->and($html)->toContain('.ws-drop:not(.hidden) { position: absolute; inset: 0; z-index: 30; display: flex; padding: .5rem; background: rgb(80 45 85 / .58);')
        ->toContain('border: 2px dashed rgb(248 244 233 / .9); border-radius: .75rem;')
        ->not->toMatch('/\.ws-drop \{[^}]*display:/')
        ->and($config['pictures']['labels']['notPicture'])->toBe(__('pictures.not_picture', [], $locale))
        ->and(__('pictures.not_picture', [], 'ar'))->not->toBe('This file is not a picture');
})->with(['en', 'ar']);
