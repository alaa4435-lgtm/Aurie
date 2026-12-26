@extends('layouts.project')

@php
    $titleKey = 'catalog.stages.' . $stage->partSlug();
    $partTitle = Lang::has($titleKey) ? __($titleKey) : $stage->title;
    $templateKey = 'catalog.templates.' . $project->template?->slug . '.name';
    $projectLabel = Lang::has($templateKey) ? __($templateKey) : $project->title;
    $tabLabels = [
        'html' => __('workspace.html'),
        'css' => __('workspace.css'),
        'js' => __('workspace.javascript'),
    ];
    $fileNames = __('workspace.focus.files');
    $guideUrl = $stage->pair ? route('stage-guide.show', [$project, $stage->pair]) : null;
    $roadmapUrl = route('projects.show', $project);
    $workspaceErrors = $errors->get('workspace');
    $lastIndex = count($tabs) - 1;
    // The stage goal, one line per file: a line belongs to the file it names (index.html, style.css, script.js)
    $goal = collect($build->instructions())->map(fn (string $line): array => [
        'text' => $line,
        'file' => collect($tabs)->first(fn (string $tab): bool => str_contains($line, $fileNames[$tab])),
    ])->all();
    $pageTitle = preg_match('/<title[^>]*>(.*?)<\/title>/is', (string) ($code['html'] ?? ''), $titleMatch) ? trim(html_entity_decode(strip_tags($titleMatch[1]))) : '';


    // Everything main.js needs. Check results are NOT here: they always come from the server.
    $config = [
        'tabs' => $tabs,
        'code' => array_intersect_key($code, array_flip($tabs)),
        'starter' => collect($tabs)->mapWithKeys(fn (string $tab) => [$tab => $build->starterFor($tab, $project->site_language)])->all(),
        // The finished parts before this one, with marks for the live code (SiteAssembler); null = a page of its own
        'previewPage' => $previewPage,
        'saveUrl' => route('stage-progress.save', $progress),
        'verifyUrl' => route('stage-progress.verify', $progress),
        'monacoBase' => 'https://cdn.jsdelivr.net/npm/monaco-editor@0.52.2/min',
        'labels' => [
            'tabs' => $tabLabels,
            'files' => $fileNames,
            'saving' => __('workspace.saving'),
            'savingWork' => __('workspace.saving_work'),
            'complete' => __('workspace.complete'),
            'saved' => __('workspace.saved'),
            'save' => __('workspace.focus.save_short'),
            'saveFailed' => __('workspace.save_failed'),
            'checking' => __('workspace.checking'),
            'verifyFailed' => __('workspace.verify_failed'),
            'resetConfirm' => __('workspace.reset_confirm'),
            'noChecks' => __('workspace.no_checks'),
            'stepOf' => __('workspace.focus.step_of', ['current' => '__CURRENT__', 'total' => '__TOTAL__']),
            'todoCount' => __('workspace.focus.todo_count', ['done' => '__DONE__', 'total' => '__TOTAL__']),
            'checkWork' => __('workspace.check_my_work'),
            'next' => __('workspace.focus.next', ['file' => '__FILE__']),
            'openFile' => __('workspace.focus.open_file', ['file' => '__FILE__']),
            'todoNext' => __('workspace.focus.todo_next', ['item' => '__ITEM__']),
            'todoTitle' => __('workspace.focus.todo'),
            'allDone' => __('workspace.focus.all_done'),
            'lockedNote' => __('workspace.focus.locked_note', ['file' => '__FILE__', 'done' => '__DONE__', 'total' => '__TOTAL__']),
            'tabLocked' => __('workspace.tab_locked'),
            'tabPassed' => __('workspace.tab_passed'),
            'editor' => collect($tabs)->mapWithKeys(fn (string $tab) => [$tab => __('workspace.editor_label', ['tab' => $fileNames[$tab]])])->all(),
            'tabNotPassed' => __('workspace.tab_not_passed'),
            'expand' => __('workspace.focus.expand'),
            'collapse' => __('workspace.focus.collapse'),
            'copy' => __('workspace.focus.copy'),
            'copied' => __('workspace.focus.copied'),
            'copyFailed' => __('workspace.focus.copy_failed'),
            'jsError' => __('workspace.js_error'),
            'hoverOn' => __('workspace.hover_on'),
            'hoverOff' => __('workspace.hover_off'),
            'leaveEditor' => __('workspace.leave_editor'),
            // Plain-words messages for likely mistakes (public/js/code-check.js)
            'codeCheck' => __('code_check'),
        ],
        // The to-do drawer opens by itself the first time each file of THIS stage is opened (localStorage)
        'todoSeenKey' => 'aurie-todo-seen-' . $progress->id,
        // The AI mentor (mentor.js): the server asks the model; the key is never here
        'pictures' => [
            ...$pictures,
            'urls' => [
                'store' => route('pictures.store'),
                'destroy' => route('pictures.destroy', ['picture' => '__ID__']),
            ],
            'labels' => [
                'added' => __('pictures.added', ['name' => '__NAME__']),
                'deleted' => __('pictures.deleted', ['name' => '__NAME__']),
                'drop' => __('pictures.drop'),
                'notPicture' => __('pictures.not_picture'),
                'uploading' => __('pictures.uploading', ['name' => '__NAME__']),
                'copied' => __('pictures.copied'),
                'deleteConfirm' => __('pictures.delete_confirm', ['name' => '__NAME__']),
                'starter' => __('pictures.starter'),
                'tooBig' => __('pictures.errors.too_big', ['name' => '__NAME__', 'size' => '__SIZE__', 'max' => '__MAX__']),
                'wrongType' => __('pictures.errors.wrong_type', ['name' => '__NAME__']),
                'tooMany' => __('pictures.errors.too_many', ['count' => '__COUNT__']),
                'server' => __('pictures.errors.server'),
                'offline' => __('pictures.errors.offline'),
            ],
        ],
        'mentor' => [
            ...$mentor,
            'urls' => [
                'explain' => route('ai.explain', $progress),
                'hint' => route('ai.hint', $progress),
                'check' => route('ai.check', $progress),
            ],
            'maxSelection' => (int) config('ai.max_selection_characters'),
            'labels' => [
                'hint' => __('ai.hint'),
                'lastAnswer' => __('ai.last_answer'),
                'mentor' => __('ai.label'),
                'thinking' => __('ai.thinking'),
                'explainTooltip' => __('ai.explain_tooltip'),
                'explain' => __('ai.explain'),
                'leftToday' => __('ai.left_today', ['count' => '__COUNT__']),
                'hintStatus' => __('ai.hint_status', ['level' => '__LEVEL__']),
                'missingOne' => trans_choice('ai.missing_status', 1),
                'missingMany' => trans_choice('ai.missing_status', 2, ['count' => '__COUNT__']),
                'explainedOne' => trans_choice('ai.explained_status', 1),
                'explainedMany' => trans_choice('ai.explained_status', 2, ['count' => '__COUNT__']),
                'error' => __('ai.error'),
                'off' => __('ai.off'),
                'limited' => __('ai.limited'),
                'throttled' => __('ai.throttled'),
                'done' => __('ai.done'),
                'allHints' => __('ai.all_hints'),
                'passed' => __('ai.passed'),
                'explainTitle' => __('ai.explain_title'),
                'explainAnother' => __('ai.explain_another'),
                'hintTitle' => __('ai.hint_title'),
                'level' => __('ai.level', ['level' => '__LEVEL__']),
                'anotherHint' => __('ai.another_hint'),
                'earlierHints' => __('ai.earlier_hints'),
                'checkTitle' => __('ai.check_title'),
                'notComplete' => __('ai.not_complete'),
                'stillMissing' => __('ai.still_missing'),
                'lastTitle' => __('ai.last_title'),
                'selectionTooLong' => __('ai.selection_too_long', ['max' => config('ai.max_selection_characters')]),
                // Phones: the same messages in a few words, so the toast stays on one line
                'short' => __('ai.short'),
            ],
        ],
    ];
@endphp

@section('title', $projectLabel . ' | ' . $partTitle)
@section('focus', '1')
@section('no_footer', '1')

@section('content')
{{--
    Workspace: one screen-high column (header, notes, code | result, bottom bar), so nothing is ever
    hidden behind a fixed bar. Code on the start side (file tabs index.html / style.css / script.js,
    one per step: each opens when the one before passes, reset at the end of the strip). The to-do list
    sits on the result side above the preview (phones: above the pane) and never covers the code.
    The bottom bar has the to-do summary and ONE button: Check my work, then "Next: style.css", then Complete.
    Brand colours only; the code theme is public/css/code-theme.css.
--}}
<style>
    .ws-page { height: 100vh; height: 100dvh; }

    /* Floating white cards on the mockup's soft lilac background (#F6F0F1; header and bar #FCF7F6) */
    .ws-card { background: #fff; border: 1px solid #EBE2EA; border-radius: 1rem; box-shadow: 0 1px 2px rgb(43 23 48 / .04), 0 8px 24px rgb(43 23 48 / .05); }

    /* Buttons: compact app buttons (36px, 6px corners, thin border, tiny shadow); 44px on touch screens.
       Display stays in the Tailwind classes, so `hidden` still wins. */
    .ws-btn { align-items: center; justify-content: center; gap: .5rem; height: 2.25rem; padding: 0 .75rem; border-radius: 6px; border: 1px solid #E3D6DE; background: #fff; color: #502D55; font-size: 14px; font-weight: 600; line-height: 1; white-space: nowrap; box-shadow: 0 1px 0 rgb(43 23 48 / .05); transition: background-color .15s, border-color .15s, color .15s; }
    .ws-btn:hover { background: #FCF7F6; border-color: #CDB9C7; }
    .ws-btn:active { background: #F2E9EE; box-shadow: none; }
    .ws-btn:focus-visible { outline: 2px solid #935073; outline-offset: 2px; }
    .ws-btn-icon { width: 2.25rem; padding: 0; }
    /* Save button: plum "Save" with the disk while there are changes; quiet "Saved" with a tick once stored */
    .ws-save [data-saved-icon], .ws-save[data-save-state="saved"] [data-save-icon] { display: none; }
    .ws-save[data-save-state="saved"] [data-saved-icon] { display: block; }
    .ws-save[data-save-state="saved"] { color: #6E5B70; }
    .ws-save[data-save-state="saving"] { cursor: progress; }
    /* Changes not stored yet: the plum button */
    .ws-save[data-save-state="unsaved"], .ws-save[data-save-state="saving"] { background: #502D55; border-color: #502D55; color: #fff; }
    .ws-save[data-save-state="unsaved"]:hover { background: #45264A; border-color: #45264A; }
    .ws-btn-primary { background: #502D55; border-color: #502D55; color: #fff; box-shadow: 0 1px 0 rgb(43 23 48 / .2); padding: 0 1rem; }
    .ws-btn-primary:hover { background: #45264A; border-color: #45264A; }
    .ws-btn-primary:active { background: #3A1F40; border-color: #3A1F40; }
    .ws-btn-primary:disabled { background: #ECE4DC; border-color: #ECE4DC; color: #6E5B70; box-shadow: none; cursor: not-allowed; }
    @media (pointer: coarse) {
        .ws-btn { height: 2.75rem; }
        .ws-btn-icon { width: 2.75rem; }
    }

    /* Expanded editor (desktop): the code takes the whole width */
    @media (min-width: 1024px) {
        [data-workspace][data-expanded] { grid-template-columns: minmax(0, 1fr); }
        [data-workspace][data-expanded] [data-pane="result"] { display: none; }
    }

    /* To-do popover: opens from the to-do chip, floating just above it (start side). Click outside or Esc closes it. */
    .ws-drawer { position: absolute; z-index: 44; bottom: calc(100% + .5rem); inset-inline-start: .5rem; width: min(26rem, calc(100vw - 1rem)); border-color: #ECE4DC; box-shadow: 0 16px 40px rgb(43 23 48 / .18), 0 2px 6px rgb(43 23 48 / .06); }
    [data-todo-scroll] { max-height: min(50vh, 26rem); }
    @media (min-width: 640px) { .ws-drawer { inset-inline-start: 1.25rem; } }
    @media (max-height: 700px) { [data-todo-scroll] { max-height: 40vh; } }

    /* To-do chip: progress ring, done/total, one "Next: …" line, chevron (points up; down while open) */
    .ws-chip { height: 2.5rem; }
    @media (pointer: coarse) { .ws-chip { height: 2.75rem; } }
    .ws-chip:hover { background: #FCF7F6; border-color: #CDB9C7; }
    [data-todo-toggle][aria-expanded="true"] { border-color: #CDB9C7; }
    [data-todo-toggle][aria-expanded="true"] [data-todo-chevron] { transform: rotate(180deg); }
    [data-todo-ring] { transition: stroke-dashoffset .3s ease-out; }
    /* My pictures */
    .ws-pic-count { position: absolute; top: .3rem; inset-inline-end: .2rem; min-width: 1rem; height: 1rem; padding: 0 .25rem; border-radius: 999px; background: #502D55; color: #fff; font-size: 10px; font-weight: 700; line-height: 1rem; text-align: center; }
    .ws-pics { position: fixed; z-index: 46; width: min(20rem, calc(100vw - 1rem)); padding: .75rem; box-shadow: 0 12px 32px rgb(43 23 48 / .18); }
    .ws-pic-add, .ws-pic { position: relative; aspect-ratio: 1; border-radius: .5rem; overflow: hidden; }
    .ws-pic-add { display: flex; align-items: center; justify-content: center; border: 1.5px dashed #A99BAB; color: #502D55; transition: border-color .15s, background-color .15s; }
    .ws-pic-add:hover { border-color: #502D55; background: #F6F0F1; }
    .ws-pic { border: 1px solid #ECE4DC; background: #F6F0F1; }
    .ws-pic img { width: 100%; height: 100%; object-fit: cover; }
    .ws-pic[aria-pressed="true"] { outline: 2px solid #502D55; outline-offset: 1px; }
    .ws-pic-add:focus-visible, .ws-pic:focus-visible { outline: 2px solid #935073; outline-offset: 2px; }
    .ws-pic-starter { position: absolute; bottom: .25rem; inset-inline-end: .25rem; width: .5rem; height: .5rem; border-radius: 999px; background: #F6DBC0; box-shadow: 0 0 0 2px #502D55; }
    .ws-pic-progress { position: absolute; inset-inline: .25rem; bottom: .25rem; height: .25rem; border-radius: 999px; background: rgb(255 255 255 / .7); overflow: hidden; }
    .ws-pic-progress > span { display: block; height: 100%; background: #502D55; transition: width .15s; }
    .ws-pic-tool { display: flex; width: 2.25rem; height: 2.25rem; align-items: center; justify-content: center; border-radius: 6px; color: #6E5B70; transition: color .15s, background-color .15s; }
    .ws-pic-tool:hover { color: #502D55; background: #F6F0F1; }
    .ws-pic-tool:focus-visible { outline: 2px solid #935073; outline-offset: 1px; }
    .ws-pic-zoom { position: absolute; z-index: 1; bottom: calc(100% + .5rem); inset-inline-end: 0; width: 14rem; max-height: 14rem; object-fit: contain; border-radius: .75rem; background: #fff; border: 1px solid #ECE4DC; box-shadow: 0 12px 32px rgb(43 23 48 / .18); pointer-events: none; }
    .ws-pic-toast { position: fixed; z-index: 47; padding: .5rem .75rem; border-radius: .5rem; background: #2A1630; color: #F8F4E9; font-size: 13px; font-weight: 600; box-shadow: 0 8px 24px rgb(43 23 48 / .25); }
    /* Drop layer: plum at ~58% so the code shows through, a dashed frame inset 8px. :not(.hidden), so the class
       `hidden` always wins (this rule comes after learner.css and would otherwise keep it on screen) */
    .ws-drop:not(.hidden) { position: absolute; inset: 0; z-index: 30; display: flex; padding: .5rem; background: rgb(80 45 85 / .58); pointer-events: none; }
    .ws-drop-box { flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: .625rem; padding: 1rem; border: 2px dashed rgb(248 244 233 / .9); border-radius: .75rem; color: #fff; font-size: 15px; font-weight: 600; text-align: center; text-shadow: 0 1px 2px rgb(43 23 48 / .35); }
    .ws-drop [data-drop-refused-icon], .ws-drop[data-state="refused"] [data-drop-icon] { display: none; }
    .ws-drop[data-state="refused"] [data-drop-refused-icon] { display: block; }
    .ws-drop[data-state="refused"] { background: rgb(43 23 48 / .6); }
    @media (hover: none) { .ws-pic-zoom { display: none !important; } }
    /* To-do list as a stepper: done = plum disc with a tick, current = bold with a soft ring, later = grey circle;
       a thin line joins the circles */
    .ws-step { position: relative; }
    .ws-step:not(:last-child)::before { content: ''; position: absolute; inset-inline-start: calc(.6875rem - 1px); top: 1.875rem; bottom: -.125rem; width: 2px; border-radius: 1px; background: #ECE4DC; }
    .ws-step-dot { width: 1.375rem; height: 1.375rem; border-radius: 999px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; margin-top: .125rem; }
    .ws-step[data-step="done"] .ws-step-dot { background: #502D55; color: #fff; }
    .ws-step[data-step="current"] .ws-step-dot { border: 2px solid #2B1730; background: #fff; box-shadow: 0 0 0 4px #EFE3EC; }
    .ws-step[data-step="later"] .ws-step-dot { border: 2px solid #A99BAB; background: #fff; }
    /* A toast is showing (an error after Check my work, say): the popover opens above it, never on top of it */
    .ws-toast:not(.hidden) ~ .ws-drawer { bottom: calc(100% + 3.75rem); }
    /* Small phones: the chip keeps the ring and done/total; the next task is in its name and in the popover */
    @media (max-width: 479px) {
        .ws-chip { flex: 0 0 auto; }
        .ws-chip .ws-next-line, .ws-chip [data-todo-chevron] { display: none; }
    }

    /* Slim brand scrollbar instead of the grey system one */
    .ws-scroll { scrollbar-width: thin; scrollbar-color: #CDB9C7 transparent; scrollbar-gutter: stable; }
    /* While more checks sit below the fold, a soft fade says "scroll" (never a half-cut row on its own) */
    [data-todo-fade] { display: none; }
    [data-todo-scroll][data-more] [data-todo-fade] { display: block; }

    /* File tabs: the open one is underlined in plum */
    .ws-file { box-shadow: inset 0 -2px 0 transparent; }
    .ws-file[aria-selected="true"] { color: #502D55; background: #fff; box-shadow: inset 0 -2px 0 #502D55; }
    .ws-file[aria-disabled="true"] { cursor: not-allowed; }
    .ws-file[data-passed] [data-tab-icon] { color: #502D55; }

    /* Code | Result switch (phones) */
    .ws-view[aria-pressed="true"] { background: #fff; color: #2B1730; box-shadow: 0 1px 2px rgb(43 23 48 / .1); }

    /* To-do dots: an outlined ring until done, then filled plum */
    .ws-dot-todo { background: transparent; box-shadow: inset 0 0 0 1.5px #935073; }
    .ws-dot-done { background: #502D55; }

    /* A code sample moves to the next line as one piece; it only breaks inside when it is wider than the card */
    [data-todo-panel] code { display: inline-block; max-width: 100%; vertical-align: top; overflow-wrap: anywhere; text-align: left; }
    [data-todo-toggle] code { display: inline; white-space: nowrap; }

    /* The goal line of the open file stands out; the other files' lines stay quiet */
    /* The open file's goal line: the same soft lilac and plum as the to-do stepper (no peach) */
    [data-goal-file][data-current] { background: #F6F0F1; border-inline-start: 2px solid #502D55; border-start-start-radius: 0; border-end-start-radius: 0; color: #2B1730; font-weight: 500; }
    /* Short screens (1366×650 laptops, phones): only the open file's goal line, so the checks stay in sight */
    @media (max-height: 760px), (max-width: 1023px) { [data-goal] li:not([data-current]) { display: none; } }


    /* Keyboard focus is always visible: every link and button of the page (their own rings win), and the editor */
    :where(.ws-page) :is(a, button, [role="switch"]):focus-visible { outline: 2px solid #935073; outline-offset: 2px; }
    [data-preview]:focus, html[data-keyboard] [data-preview-box]:focus-within [data-preview] { outline: 2px solid #935073; outline-offset: -2px; }
    [data-editor-host]::after { content: ""; position: absolute; inset: 0; z-index: 5; pointer-events: none; border-radius: 0 0 1rem 1rem; box-shadow: inset 0 0 0 2px transparent; }
    html[data-keyboard] [data-editor-host]:focus-within::after { box-shadow: inset 0 0 0 2px #F6DBC0; }

    /* Hover preview: only on touch screens (no mouse, so :hover never shows by itself) */
    .ws-hover-row { display: none; }
    @media (hover: none) { .ws-hover-row { display: flex; } }
    .ws-switch-track { position: relative; width: 2.25rem; height: 1.25rem; border-radius: 999px; background: #ECE4DC; box-shadow: inset 0 0 0 1px #CDB9C7; transition: background-color .15s; }
    .ws-switch-thumb { position: absolute; top: .125rem; inset-inline-start: .125rem; width: 1rem; height: 1rem; border-radius: 999px; background: #fff; box-shadow: 0 1px 2px rgb(43 23 48 / .25); transition: inset-inline-start .15s; }
    [data-hover-switch][aria-checked="true"] .ws-switch-track { background: #502D55; box-shadow: none; }
    [data-hover-switch][aria-checked="true"] .ws-switch-thumb { inset-inline-start: 1.125rem; }

    /* Phone turned sideways: thin header and bar, code and result side by side, the to-do list a drawer over the result */
    @media (orientation: landscape) and (max-height: 500px) and (max-width: 1023px) {
        .ws-page [data-ws-header-row] { height: 2.75rem; }
        .ws-page [data-ws-header-row] .ws-btn { height: 2.25rem; }
        .ws-page [data-ws-header-row] .ws-btn-icon { width: 2.25rem; }
        .ws-page [data-view-switch] { display: none; }
        .ws-page [data-workspace] { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); grid-template-rows: minmax(0, 1fr); gap: .5rem; padding: .375rem .5rem; }
        .ws-page [data-pane] { display: flex !important; }
        .ws-page .ws-file, .ws-page [data-copy], .ws-page [data-reset-tab] { min-height: 2.5rem; }
        .ws-page [data-result-head] { height: 2.5rem; }
        .ws-page [data-fallback] { font-size: 14px; line-height: 22px; padding: .5rem 1rem; }
        .ws-page [data-ws-bar-row] { height: 3.25rem; min-height: 0; flex-wrap: nowrap; padding-block: 0; }
        .ws-page [data-mentor] { display: none; }
        .ws-drawer { position: fixed; z-index: 40; top: 3.25rem; bottom: 3.75rem; inset-inline-start: auto; inset-inline-end: .5rem; width: min(24rem, calc(50vw - .75rem)); margin: 0; box-shadow: 0 12px 32px rgb(43 23 48 / .18); }
        .ws-page .ws-toast:not(.hidden) ~ .ws-drawer { bottom: 3.75rem; }
        .ws-drawer [data-todo-scroll] { max-height: none; height: 100%; }
    }

    /* ───── AI mentor (bottom bar + answer card) ───── */
    .ws-btn[aria-disabled="true"] { opacity: .5; cursor: not-allowed; }
    .ws-btn[aria-disabled="true"]:hover { background: #fff; border-color: #E3D6DE; }
    .ws-btn:disabled { cursor: progress; }
    .ws-btn:not(.ws-btn-primary):disabled { opacity: .6; }
    .ws-spin { width: 1rem; height: 1rem; border-radius: 999px; border: 2px solid currentColor; border-inline-end-color: transparent; animation: ws-spin .7s linear infinite; }
    @keyframes ws-spin { to { transform: rotate(360deg); } }
    .ws-ai-card { position: absolute; z-index: 45; bottom: calc(100% + .5rem); inset-inline-end: 1rem; width: min(28rem, calc(100vw - 2rem)); max-height: min(62vh, 34rem); display: flex; flex-direction: column; background: #fff; border: 1px solid #EBE2EA; border-radius: 1rem; box-shadow: 0 16px 40px rgb(43 23 48 / .18), 0 2px 6px rgb(43 23 48 / .06); }
    .ws-ai-card.hidden { display: none; }
    .ws-ai-answer p + p { margin-top: .5rem; }
    .ws-ai-card summary { list-style: none; cursor: pointer; }
    .ws-ai-card summary::-webkit-details-marker { display: none; }
    .ws-ai-code { background: #2A1630; color: #F3ECE4; border-radius: .5rem; padding: .625rem .875rem; font-size: 13px; line-height: 1.6; overflow-x: auto; white-space: pre; text-align: left; }
    .ws-ai-selection { background: rgb(246 219 192 / .28); }
    /* Status, loading and errors: one small toast just above the bar (end side); it may take two lines on phones */
    .ws-toast { position: absolute; z-index: 44; bottom: calc(100% + .5rem); inset-inline-end: .5rem; display: flex; align-items: center; gap: .5rem; max-width: min(30rem, calc(100vw - 1rem)); padding: .375rem .25rem .375rem .75rem; padding-inline: .75rem .25rem; border: 1px solid #ECE4DC; border-radius: .75rem; background: #fff; color: #2B1730; font-size: 13px; line-height: 1.125rem; box-shadow: 0 8px 24px rgb(43 23 48 / .14); }
    .ws-toast.hidden { display: none; }
    .ws-toast-text { display: -webkit-box; -webkit-box-orient: vertical; -webkit-line-clamp: 2; overflow: hidden; }
    @media (min-width: 640px) { .ws-toast { inset-inline-end: 1.25rem; } .ws-toast-text { -webkit-line-clamp: 1; } }

    /* Robot button: requests left in a small badge, a peach dot when there is a last answer to open again */
    .ws-badge { position: absolute; top: -.4rem; inset-inline-end: -.45rem; min-width: 1.25rem; height: 1.25rem; padding: 0 .3rem; border-radius: 999px; background: #502D55; color: #fff; font-size: 11px; font-weight: 600; line-height: 1.25rem; text-align: center; box-shadow: 0 0 0 2px #FCF7F6; }
    .ws-last-dot { position: absolute; bottom: -.15rem; inset-inline-end: -.15rem; width: .625rem; height: .625rem; border-radius: 999px; background: #F6DBC0; box-shadow: 0 0 0 2px #FCF7F6; }

    /* Below 700px Explain and Hint are icons with tooltips (the label stays for screen readers); Check my work keeps its text */
    @media (max-width: 699px) {
        .ws-ai-btn { width: 2.75rem; padding: 0; }
        .ws-ai-text { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0; }
    }
    @media (max-width: 639px) {
        .ws-ai-card { inset-inline: 0; bottom: 100%; width: auto; max-height: 68vh; border-radius: 1rem 1rem 0 0; border-bottom: 0; box-shadow: 0 -12px 32px rgb(43 23 48 / .18); }
    }

    @media (prefers-reduced-motion: no-preference) {
        .ws-ai-card:not(.hidden) { animation: ws-drawer-in .15s ease-out; }
        .ws-pop { animation: ws-pop .45s cubic-bezier(.3, 1.6, .5, 1); }
        @keyframes ws-pop { from { transform: scale(.4); opacity: .3; } to { transform: none; opacity: 1; } }
        [data-todo-panel]:not(.hidden) { animation: ws-drawer-in .15s ease-out; }
        @keyframes ws-drawer-in { from { transform: translateY(6px); opacity: 0; } to { transform: none; opacity: 1; } }
        .ws-check, .ws-dot-todo, .ws-dot-done { transition: background-color .25s ease-out, color .25s ease-out, box-shadow .25s ease-out; }
    }
</style>

<div class="ws-page flex flex-col overflow-hidden">

{{-- ───────── Header: back, logo, "Project | Stage", save status, guide, language ───────── --}}
<header class="z-30 shrink-0 border-b border-[#EBE2EA] bg-[#FCF7F6]">
    <div class="flex h-16 items-center gap-2 px-2 sm:gap-4 sm:px-5" data-ws-header-row>
        <a href="{{ $roadmapUrl }}" aria-label="{{ __('workspace.focus.close') }}" title="{{ __('workspace.focus.close') }}"
            class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-md text-[#502D55] transition-colors hover:text-[#935073] focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#935073]" data-workspace-back>
            <svg class="h-5 w-5 rtl:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
        </a>
        <x-ui.logo :href="auth()->user()->dashboardUrl()" class="hidden shrink-0 !text-[26px] text-[#502D55] sm:inline-flex" />
        <span class="hidden h-7 w-px bg-[#EBE2EA] sm:block" aria-hidden="true"></span>
        {{-- One line in the house format "Project | Stage" (phones: the stage; the project stays for screen readers) --}}
        <h1 class="min-w-0 truncate font-serif text-sm text-[#2B1730] sm:text-[17px]" data-workspace-title><span class="sr-only sm:not-sr-only"><span class="font-medium text-[#6E5B70]">{{ $projectLabel }}</span> | </span><span class="font-semibold">{{ $partTitle }}</span></h1>

        <div class="ms-auto flex shrink-0 items-center gap-1 sm:gap-2">
            {{-- One button for saving: "Save" while there are changes, "Saving..." on the way, "Saved" once stored.
                 Saving is automatic; Ctrl+S (⌘S) or a click saves now. Phones: the icon only. --}}
            <button type="button" title="{{ __('workspace.focus.save') }}" aria-keyshortcuts="Control+S Meta+S" data-save-now data-save-shortcut data-save-state="saved" class="ws-btn ws-save inline-flex">
                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" data-save-icon><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><path d="M17 21v-8H7v8M7 3v5h8"/></svg>
                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" data-saved-icon><polyline points="20 6 9 17 4 12"/></svg>
                <span class="sr-only sm:not-sr-only" data-save-label>{{ __('workspace.saved') }}</span>
            </button>
            {{-- Read out once the code is stored (or could not be) --}}
            <span class="sr-only" role="status" aria-live="polite" data-save-status></span>
            @if ($guideUrl)
                {{-- A new tab, so the learner can look at the lesson and keep their code open --}}
                <a href="{{ $guideUrl }}" target="_blank" rel="noopener" title="{{ __('workspace.open_guide') }}" data-open-guide class="ws-btn inline-flex">
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>
                    <span>{{ __('workspace.focus.guide') }}</span><span class="sr-only"> ({{ __('workspace.focus.new_tab') }})</span>
                </a>
            @endif
            <x-layout.language-switcher class="shrink-0" />
        </div>
    </div>
</header>

@if ($workspaceErrors)
    <div class="max-h-[30vh] shrink-0 overflow-y-auto bg-[#F6F0F1] px-2 pt-2 sm:px-4 sm:pt-4">
            <div class="rounded-xl border border-[#B91C1C]/30 bg-white p-3 text-sm text-[#B91C1C]" role="alert" data-complete-errors>
                <p class="font-semibold">{{ __('workspace.complete_failed') }}</p>
                <ul class="mt-1 list-disc space-y-1 ps-5">
                    @foreach ($workspaceErrors as $message)
                        <li>{{ \App\Support\GuideText::format($message) }}</li>
                    @endforeach
                </ul>
            </div>
    </div>
@endif

{{-- Phones: one pane at a time --}}
<div class="bg-[#F6F0F1] pt-2 lg:hidden" data-view-switch><div class="mx-2 flex shrink-0 gap-1 rounded-xl border border-[#EBE2EA] bg-[#EBE2EA]/70 p-1 sm:mx-4 lg:hidden" role="group" aria-label="{{ __('workspace.focus.view') }}">
    <button type="button" class="ws-view min-h-[44px] flex-1 rounded-md px-3 text-sm font-semibold text-[#6E5B70] focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#935073]" aria-pressed="true" data-view="code">{{ __('workspace.focus.view_code') }}</button>
    <button type="button" class="ws-view min-h-[44px] flex-1 rounded-md px-3 text-sm font-semibold text-[#6E5B70] focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#935073]" aria-pressed="false" data-view="result">{{ __('workspace.focus.view_result') }}</button>
</div></div>

<div class="flex min-h-0 flex-1 flex-col gap-2 bg-[#F6F0F1] p-2 sm:gap-3 sm:p-4 lg:grid lg:grid-cols-2 lg:grid-rows-[minmax(0,1fr)] lg:gap-4" data-workspace>

    {{-- ───────── Code ───────── --}}
    <section class="ws-card relative flex min-h-0 min-w-0 flex-1 flex-col overflow-hidden lg:col-start-1 lg:row-start-1 lg:flex" aria-label="{{ __('workspace.code_editor') }}" data-pane="code">
        @if ($pictures['enabled'])
            {{-- Shown only while a file from the computer is dragged over the page (drop-overlay.js) --}}
            <div class="ws-drop hidden" aria-hidden="true" data-pictures-drop>
                <div class="ws-drop-box">
                    <svg class="h-9 w-9" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" data-drop-icon><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h7"/><path d="M16 5h6M19 2v6"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.1-3.1a2 2 0 0 0-2.8 0L6 21"/></svg>
                    <svg class="h-9 w-9" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" data-drop-refused-icon><circle cx="12" cy="12" r="9"/><path d="m5.6 5.6 12.8 12.8"/></svg>
                    <span data-pictures-drop-text>{{ __('pictures.drop') }}</span>
                </div>
            </div>
        @endif
        <div class="flex shrink-0 items-stretch border-b border-[#EBE2EA] bg-[#FAF5F6]">
            {{-- One file tab per step --}}
            <div class="flex min-w-0 flex-1" role="tablist" aria-label="{{ __('workspace.focus.steps') }}">
                @foreach ($tabs as $index => $tab)
                    <button type="button" role="tab" id="ws-tab-{{ $tab }}"
                        class="ws-file flex min-h-[48px] min-w-0 flex-1 items-center justify-center gap-2 px-2 font-mono text-[13px] font-semibold text-[#6E5B70] transition-colors hover:text-[#502D55] focus-visible:outline focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-[#935073] max-sm:gap-1.5 max-sm:px-1.5 sm:px-4 lg:flex-none lg:justify-start"
                        dir="ltr" data-tab="{{ $tab }}" aria-controls="ws-panel-{{ $tab }}"
                        tabindex="{{ $index === 0 ? '0' : '-1' }}"
                        aria-selected="{{ $index === 0 ? 'true' : 'false' }}"
                        aria-disabled="{{ $index === 0 ? 'false' : 'true' }}"
                        @if ($index > 0) title="{{ __('workspace.tab_locked') }}" @endif>
                        <span class="flex h-4 w-4 items-center justify-center" data-tab-icon="{{ $tab }}" aria-hidden="true">
                            @if ($index > 0)
                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="currentColor"><path d="M17 8h-1V6a4 4 0 0 0-8 0v2H7a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-9a2 2 0 0 0-2-2zm-7-2a2 2 0 0 1 4 0v2h-4V6z"/></svg>
                            @else
                                <span class="h-2.5 w-2.5 rounded-full" style="background: var(--code-dot-{{ $tab }})"></span>
                            @endif
                        </span>
                        {{ $fileNames[$tab] }}
                        <span class="sr-only" data-tab-status="{{ $tab }}">{{ $index > 0 ? __('workspace.tab_locked') : __('workspace.tab_not_passed') }}</span>
                    </button>
                @endforeach
            </div>

            {{-- Tools for the open file sit with the files: copy, reset, wider editor (desktop) --}}
            <button type="button" aria-label="{{ __('workspace.focus.copy') }}" title="{{ __('workspace.focus.copy') }}" data-copy
                class="hidden min-h-[44px] w-11 shrink-0 items-center justify-center text-[#6E5B70] transition-colors hover:bg-white hover:text-[#502D55] focus-visible:outline focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-[#935073] sm:flex">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" data-copy-icon><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                <svg class="hidden h-4 w-4 text-[#502D55]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" data-copied-icon><polyline points="20 6 9 17 4 12"/></svg>
            </button>
            <span class="sr-only" role="status" aria-live="polite" data-copy-status></span>
            {{-- Reset acts on the open file: the icon only, its name in the tooltip and for screen readers --}}
            <button type="button" aria-label="{{ __('workspace.reset_tab') }}" title="{{ __('workspace.reset_tab') }}" data-reset-tab
                class="flex min-h-[44px] w-11 shrink-0 items-center justify-center text-[#6E5B70] transition-colors hover:bg-white hover:text-[#502D55] focus-visible:outline focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-[#935073]">
                <svg class="h-4 w-4 shrink-0 rtl:-scale-x-100" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/></svg>
            </button>
            <button type="button" aria-pressed="false" aria-label="{{ __('workspace.focus.expand') }}" title="{{ __('workspace.focus.expand') }}" data-expand
                class="hidden min-h-[44px] w-11 shrink-0 items-center justify-center text-[#6E5B70] transition-colors hover:bg-white hover:text-[#502D55] focus-visible:outline focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-[#935073] lg:flex">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" data-expand-icon><polyline points="15 3 21 3 21 9"/><polyline points="9 21 3 21 3 15"/><line x1="21" y1="3" x2="14" y2="10"/><line x1="3" y1="21" x2="10" y2="14"/></svg>
                <svg class="hidden h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" data-collapse-icon><polyline points="4 14 10 14 10 20"/><polyline points="20 10 14 10 14 4"/><line x1="14" y1="10" x2="21" y2="3"/><line x1="3" y1="21" x2="10" y2="14"/></svg>
            </button>
            @if ($pictures['enabled'])
                {{-- My pictures: the icon and how many the learner has; the panel opens under it --}}
                <button type="button" aria-expanded="false" aria-controls="ws-pictures" aria-label="{{ __('pictures.button') }}" title="{{ __('pictures.button') }}" data-pictures-toggle
                    class="relative flex min-h-[44px] w-11 shrink-0 items-center justify-center text-[#6E5B70] transition-colors hover:bg-white hover:text-[#502D55] focus-visible:outline focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-[#935073] aria-expanded:bg-white aria-expanded:text-[#502D55]">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-5-5L5 21"/></svg>
                    <span class="ws-pic-count{{ count($pictures['own']) === 0 ? ' hidden' : '' }}" dir="ltr" aria-hidden="true" data-pictures-count>{{ count($pictures['own']) }}</span>
                </button>
            @endif
        </div>


        <p class="hidden shrink-0 bg-white px-4 py-2 text-sm text-[#B91C1C]" role="alert" data-save-error></p>
        {{-- Why a file is still locked, shown when the learner clicks it (a tooltip never shows on phones) --}}
        <p class="hidden shrink-0 items-center gap-2 border-b border-[#EBE2EA] bg-[#FCF7F6] px-4 py-2 text-sm font-medium text-[#502D55]" role="status" aria-live="polite" data-locked-note></p>
        <p class="hidden shrink-0 bg-[#F6F0F1] px-4 py-2 text-sm text-[#6E5B70]" data-editor-fallback-note>{{ __('workspace.editor_fallback') }}</p>

        {{-- The editor is always left-to-right, even on Arabic pages --}}
        <div class="relative min-h-0 flex-1 overflow-hidden bg-[#2A1630] text-left" dir="ltr" data-editor-host>
            @foreach ($tabs as $index => $tab)
                <div id="ws-panel-{{ $tab }}" role="tabpanel" aria-labelledby="ws-tab-{{ $tab }}" data-panel="{{ $tab }}" @class(['h-full', 'hidden' => $index > 0])>
                    <textarea class="code-font h-full w-full resize-none border-0 bg-[#2A1630] p-4 text-[15px] leading-[1.7] text-[#F3ECE4] focus:ring-0"
                        dir="ltr" spellcheck="false" autocapitalize="off" autocomplete="off"
                        aria-label="{{ __('workspace.editor_label', ['tab' => $fileNames[$tab]]) }}"
                        data-fallback="{{ $tab }}">{{ $code[$tab] }}</textarea>
                </div>
            @endforeach
        </div>

        {{-- The first likely mistake of the open file, with its line (public/js/code-check.js). Under the code, never over it. --}}
        <p class="hidden shrink-0 items-start gap-2 border-t border-[#B91C1C]/20 bg-white px-4 py-2 text-sm font-medium leading-6 text-[#B91C1C]" role="status" aria-live="polite" dir="auto" data-code-problem></p>
    </section>

    {{-- ───────── Result ───────── --}}
    <section class="ws-card hidden min-h-0 min-w-0 flex-1 flex-col overflow-hidden lg:col-start-2 lg:row-start-1 lg:flex" aria-label="{{ __('workspace.live_preview') }}" data-pane="result">
        <div class="flex h-12 shrink-0 items-center gap-2 border-b border-[#EBE2EA] ps-4 pe-2" data-result-head>
            <svg class="h-4 w-4 shrink-0 text-[#502D55]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="4" width="20" height="13" rx="2"/><path d="M8 21h8M12 17v4"/></svg>
            <p class="text-[15px] font-semibold text-[#2B1730]">{{ __('workspace.live_preview') }}</p>
            {{-- The learner's <title>, shown like a browser tab, so a changed title shows at once. A fragment (one part of the site, like a <nav>) has no <title>. --}}
            @if ($build->mode === \App\Models\StageBuild::MODE_DOCUMENT)
            <p class="ms-auto flex min-w-0 max-w-[55%] items-center gap-2 rounded-md border border-[#EBE2EA] bg-[#FCF7F6] px-2.5 py-1.5 text-[13px] text-[#2B1730]" title="{{ __('workspace.focus.page_title') }}" data-page-title-tab>
                {{-- The same icon the published website shows in its browser tab (it has none of its own, so the browser uses /favicon.ico) --}}
                <img src="{{ asset('favicon.svg') }}" alt="" class="h-3.5 w-3.5 shrink-0 rounded-sm" data-page-title-icon>
                <span class="sr-only">{{ __('workspace.focus.page_title') }}:</span>
                <span class="truncate" dir="auto" data-page-title data-untitled="{{ __('workspace.focus.untitled') }}">{{ $pageTitle ?: __('workspace.focus.untitled') }}</span>
            </p>
            @endif
        </div>
        @if (in_array('css', $tabs, true))
            {{-- Touch screens have no mouse: this switch shows the :hover styles in the preview --}}
            <div class="ws-hover-row shrink-0 items-center justify-between gap-3 border-b border-[#EBE2EA] bg-[#FCF7F6] ps-4 pe-2 text-[13px] font-medium text-[#2B1730]" data-hover-row>
                <span id="ws-hover-label">{{ __('workspace.hover_preview') }}</span>
                <button type="button" role="switch" aria-checked="false" aria-labelledby="ws-hover-label" data-hover-switch
                    class="inline-flex min-h-[44px] items-center gap-2 rounded-md px-2 text-[13px] font-semibold text-[#502D55]">
                    <span class="ws-switch-track" aria-hidden="true"><span class="ws-switch-thumb"></span></span>
                    <span data-hover-state>{{ __('workspace.hover_off') }}</span>
                </button>
            </div>
        @endif
        <div class="flex min-h-0 flex-1 flex-col bg-white" data-preview-box>
            <iframe sandbox="allow-scripts" title="{{ __('workspace.live_preview') }}" class="w-full flex-1 bg-white" data-preview></iframe>
            <p class="hidden border-t border-[#B91C1C]/20 bg-white px-4 py-2 text-sm text-[#B91C1C]" role="alert" data-js-error>{{ __('workspace.js_error') }}</p>
        </div>
    </section>
</div>

{{-- Phones: a light dim behind the to-do sheet; a tap on it closes the sheet (styles: learner.css) --}}
<div class="ws-dim hidden" aria-hidden="true" data-todo-dim></div>

{{-- ───────── Bottom bar: the to-do chip, the AI mentor (robot, Explain, Hint) and ONE primary button ───────── --}}
<div class="relative z-30 shrink-0 border-t border-[#EBE2EA] bg-[#FCF7F6]">
    @if ($pictures['enabled'])
        {{-- ───────── My pictures: opens under its icon in the file row (fixed, so the code card cannot cut it) ───────── --}}
        <div id="ws-pictures" class="ws-pics ws-card hidden" role="dialog" aria-label="{{ __('pictures.button') }}" data-pictures-panel>
            <div class="grid grid-cols-4 gap-2" data-pictures-grid>
                <button type="button" class="ws-pic-add" title="{{ __('pictures.upload') }} · {{ __('pictures.limits', ['max' => $pictures['maxMb']]) }}" aria-label="{{ __('pictures.upload') }} ({{ __('pictures.limits', ['max' => $pictures['maxMb']]) }})" data-pictures-add>
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                </button>
            </div>
            <p class="mt-2 hidden text-[13px] leading-5 text-[#B91C1C]" role="alert" data-pictures-error><span data-pictures-error-text></span> <button type="button" class="hidden font-semibold text-[#502D55] transition-colors hover:text-[#935073]" data-pictures-retry>{{ __('pictures.try_again') }}</button></p>
            {{-- The selected picture: its name to write in the code, copy, delete --}}
            <div class="mt-2 flex min-h-[2.25rem] items-center gap-1 border-t border-[#ECE4DC] pt-2" data-pictures-selected>
                <code class="min-w-0 flex-1 truncate font-mono text-[13px] text-[#2B1730]" dir="ltr" data-pictures-name></code>
                <button type="button" class="ws-pic-tool" aria-label="{{ __('pictures.copy_name') }}" title="{{ __('pictures.copy_name') }}" data-pictures-copy>
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                </button>
                <button type="button" class="ws-pic-tool hover:!text-[#B91C1C]" aria-label="{{ __('pictures.delete') }}" title="{{ __('pictures.delete') }}" data-pictures-delete>
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>
                </button>
            </div>
            {{-- Delete, asked in the panel (no browser dialog) --}}
            <div class="mt-2 hidden rounded-lg bg-[#F6F0F1] p-2 text-[13px] leading-5 text-[#2B1730]" role="alertdialog" aria-labelledby="ws-pictures-confirm-text" data-pictures-confirm>
                <p id="ws-pictures-confirm-text" data-pictures-confirm-text></p>
                <div class="mt-2 flex justify-end gap-2">
                    <button type="button" class="ws-btn inline-flex !h-8" data-pictures-keep>{{ __('pictures.keep') }}</button>
                    <button type="button" class="ws-btn inline-flex !h-8 !border-[#B91C1C] !bg-[#B91C1C] !text-white hover:!bg-[#991B1B]" data-pictures-delete-yes>{{ __('pictures.delete_yes') }}</button>
                </div>
            </div>
            <img class="ws-pic-zoom hidden" alt="" data-pictures-zoom>
            <input type="file" class="hidden" accept="image/jpeg,image/png,image/webp" aria-label="{{ __('pictures.upload') }}" data-pictures-input>
        </div>
        <p class="ws-pic-toast hidden" role="status" data-pictures-toast></p>
        <span class="sr-only" aria-live="polite" data-pictures-live></span>
    @endif

    {{-- ───────── Status, loading and errors: one small toast above the bar (the live region is the sr-only line below) ───────── --}}
    <div class="ws-toast hidden" data-mentor-toast>
        <span class="hidden ws-spin shrink-0 text-[#502D55]" aria-hidden="true" data-mentor-toast-spinner></span>
        <svg class="hidden h-4 w-4 shrink-0 text-[#B45309]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" data-mentor-alert><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
        <span class="ws-toast-text min-w-0" dir="auto" data-mentor-status></span>
        <button type="button" class="hidden shrink-0 rounded font-semibold text-[#502D55] transition-colors hover:text-[#935073] disabled:cursor-not-allowed disabled:opacity-50" data-mentor-retry>{{ __('ai.try_again') }}</button>
        <button type="button" aria-label="{{ __('ai.close') }}" title="{{ __('ai.close') }}" data-mentor-toast-close
            class="flex h-7 w-7 shrink-0 items-center justify-center rounded-md text-[#6E5B70] transition-colors hover:bg-[#F6F0F1] hover:text-[#502D55]">
            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
        </button>
    </div>
    {{-- Status for screen readers, and the answer itself: always in the page (never inside a hidden part), so nothing is lost --}}
    <span class="sr-only" role="status" aria-live="polite" data-mentor-live></span>
    <span class="sr-only" aria-live="polite" data-mentor-announce></span>

    {{-- ───────── To-do popover: opens from the to-do chip, floating above it (click outside or Esc closes it) ───────── --}}
    <section id="ws-todo" class="ws-drawer ws-card hidden" role="region" aria-labelledby="ws-todo-title" data-todo-panel>
        <span class="ws-sheet-only ws-sheet-grabber" aria-hidden="true"></span>
        <div class="ws-scroll overflow-y-auto rounded-2xl px-4 pb-3 pt-1 sm:px-5 sm:pb-4" data-todo-scroll>
            {{-- Step label + the checks: the checks are the one place that says what to do --}}
            <div class="flex items-center justify-between gap-3" data-todo-head>
                {{-- Phones: the sheet's own title, "To do 0/2" (main.js fills in the numbers) --}}
                <p id="ws-todo-sheet-title" class="ws-sheet-only ws-sheet-title">{{ __('workspace.focus.todo_title') }} <span dir="ltr" data-todo-sheet-count>0/0</span></p>
                <h2 id="ws-todo-title" tabindex="-1" class="min-w-0 text-xs font-medium uppercase tracking-[0.08em] rtl:tracking-normal text-[#6E5B70] focus:outline-none rtl:text-[13px]" data-step-label>{{ __('workspace.focus.step_of', ['current' => 1, 'total' => count($tabs)]) }} · <span dir="ltr">{{ $fileNames[$tabs[0]] }}</span></h2>
                <button type="button" aria-label="{{ __('workspace.focus.todo_hide') }}" title="{{ __('workspace.focus.todo_hide') }}" data-todo-close
                    class="-me-2 flex h-11 w-11 shrink-0 items-center justify-center rounded-lg text-[#6E5B70] transition-colors hover:bg-[#F6F0F1] hover:text-[#502D55] focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#935073]">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </button>
            </div>
            {{-- The stage goal, one line per file; the open file's line stands out --}}
            @if ($goal !== [])
                <div class="mb-3" data-goal>
                    <h3 class="text-xs font-semibold uppercase tracking-[0.08em] rtl:tracking-normal rtl:text-[13px] text-[#6E5B70]">{{ __('workspace.focus.goal') }}</h3>
                    <ul class="mt-1 space-y-0.5 text-sm leading-6 text-[#6E5B70]">
                        @foreach ($goal as $line)
                            <li class="rounded-lg px-2 py-0.5" @if ($line['file']) data-goal-file="{{ $line['file'] }}" @endif @if ($line['file'] === $tabs[0]) data-current @endif>{{ \App\Support\GuideText::format($line['text']) }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            <p class="text-xs text-[#6E5B70] empty:hidden" aria-live="polite" data-verify-status>{{ __('workspace.checking') }}</p>
            <ul class="ws-steps mt-2 text-[15px]" data-checks></ul>
            {{-- Optional "make it yours" steps of the open file (a picture, for example): never checked, never counted --}}
            @foreach ($tabs as $tab)
                @php $extras = $build->extrasFor($tab, app()->getLocale()); @endphp
                @if ($extras !== [])
                    <div class="mt-3 hidden border-t border-[#ECE4DC] pt-3" data-extras="{{ $tab }}">
                        <p class="text-xs font-semibold text-[#935073]">{{ __('workspace.extras_title') }}</p>
                        <ul class="mt-1 space-y-2 text-sm leading-6 text-[#2B1730]">
                            @foreach ($extras as $extra)
                                <li dir="auto" class="break-words">{!! \App\Support\GuideText::format($extra) !!}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            @endforeach
            <div class="pointer-events-none sticky bottom-0 -mx-4 -mt-8 h-8 bg-gradient-to-t from-white sm:-mx-5" aria-hidden="true" data-todo-fade></div>
        </div>
    </section>

    {{-- ───────── AI mentor answer: a card just above the bar (phones: a bottom sheet); never moves the code ───────── --}}
    <section id="ws-ai-card" class="ws-ai-card hidden" role="region" aria-labelledby="ws-ai-title" tabindex="-1" data-ai-card>
        <div class="flex items-start justify-between gap-3 px-4 pt-3 sm:px-5">
            <div class="flex min-w-0 flex-wrap items-center gap-2 pt-1.5">
                <h2 id="ws-ai-title" class="text-[15px] font-semibold text-[#2B1730]" data-ai-title></h2>
                <span class="hidden rounded-md bg-[#F6DBC0] px-2 py-0.5 text-xs font-semibold text-[#502D55]" data-ai-chip></span>
            </div>
            <button type="button" aria-label="{{ __('ai.close') }}" title="{{ __('ai.close') }}" data-ai-close
                class="-me-2 flex h-11 w-11 shrink-0 items-center justify-center rounded-lg text-[#6E5B70] transition-colors hover:bg-[#F6F0F1] hover:text-[#502D55] focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#935073]">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
            </button>
        </div>
        <div class="ws-scroll min-h-0 flex-1 overflow-y-auto px-4 pb-4 pt-1 text-[15px] leading-6 text-[#2B1730] sm:px-5" data-ai-body></div>
    </section>

    @php
        // The robot's start (mentor.js keeps it in sync): requests left, and whether a last answer can open again
        $hasLastAnswer = $mentor['last'] !== null;
        $leftToday = $mentor['remaining'] !== null ? __('ai.left_today', ['count' => $mentor['remaining']]) : null;
        $robotLabel = collect([$hasLastAnswer ? __('ai.last_answer') : null, $mentor['available'] ? $leftToday : __('ai.off')])->filter()->implode(' · ') ?: __('ai.label');
    @endphp

    {{-- ───────── Phones: the robot's menu, above the robot (robot-menu.js); wider screens have Explain and Hint in the bar ───────── --}}
    <div class="ws-robot-menu ws-card hidden" data-robot-panel>
        <div id="ws-robot-menu" role="menu" aria-label="{{ __('ai.label') }}" data-robot-menu>
            <button type="button" role="menuitem" tabindex="-1" class="ws-robot-item" data-robot-item="explain">
                <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
                <span>{{ __('ai.menu.explain') }}</span>
            </button>
            <button type="button" role="menuitem" tabindex="-1" class="ws-robot-item" data-robot-item="hint">
                <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 18h6"/><path d="M10 22h4"/><path d="M12 2a7 7 0 0 0-4 12.7c.6.5 1 1.3 1 2.3h6c0-1 .4-1.8 1-2.3A7 7 0 0 0 12 2z"/></svg>
                <span>{{ __('ai.menu.hint') }}</span>
            </button>
            <button type="button" role="menuitem" tabindex="-1" class="ws-robot-item" data-robot-item="last" aria-disabled="{{ $hasLastAnswer ? 'false' : 'true' }}">
                <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 11.5a8.4 8.4 0 0 1-9 8.4 9 9 0 0 1-3.9-.9L3 21l1.9-5.1A8.4 8.4 0 1 1 21 11.5z"/></svg>
                <span>{{ __('ai.last_answer') }}</span>
                <span @class(['ws-robot-new', 'hidden' => ! $hasLastAnswer]) aria-hidden="true" data-robot-new></span>
            </button>
        </div>
        <p class="ws-robot-left" data-robot-left>{{ $mentor['available'] ? $leftToday : __('ai.off') }}</p>
    </div>

    <div class="flex h-[4.25rem] items-center gap-2 px-2 sm:gap-3 sm:px-5" data-ws-bar-row>
        {{-- To-do chip: ring, done/total, the next task on one line; opens the to-do popover above it --}}
        <button type="button" aria-expanded="false" aria-controls="ws-todo" data-todo-toggle
            class="ws-chip flex min-w-0 flex-1 items-center gap-2 overflow-hidden rounded-lg border border-[#ECE4DC] bg-white ps-2 pe-1.5 text-start transition-colors sm:max-w-[22rem] lg:max-w-[28rem]">
            {{-- Ring with done/total inside it --}}
            <span class="relative flex h-8 w-8 shrink-0 items-center justify-center">
                <svg class="absolute inset-0 h-8 w-8 -rotate-90" viewBox="0 0 24 24" aria-hidden="true" data-todo-ring-svg>
                    <circle cx="12" cy="12" r="10.5" fill="none" stroke="#ECE4DC" stroke-width="1.5"/>
                    <circle cx="12" cy="12" r="10.5" fill="none" stroke="#502D55" stroke-width="1.5" stroke-linecap="round" stroke-dasharray="65.97" stroke-dashoffset="65.97" data-todo-ring />
                </svg>
                <span class="relative text-[10px] font-semibold tabular-nums text-[#2B1730]" dir="ltr" data-todo-fraction>0/0</span>
            </span>
            <span class="ws-next-line min-w-0 flex-1 truncate text-[13px] text-[#2B1730] sm:text-sm" data-todo-count>{{ __('workspace.checking') }}</span>
            <svg class="h-4 w-4 shrink-0 text-[#6E5B70] transition-transform" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" data-todo-chevron><polyline points="18 15 12 9 6 15"/></svg>
        </button>

        {{-- AI mentor: the robot (requests left; opens the last answer again), Explain, Hint --}}
        <div class="ms-auto flex shrink-0 items-center" data-mentor>
            <button type="button" aria-controls="ws-ai-card" aria-label="{{ $robotLabel }}" title="{{ $robotLabel }}" data-mentor-last
                class="ws-btn ws-btn-icon relative inline-flex">
                <svg class="h-5 w-5 text-[#502D55]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="8" width="16" height="12" rx="3"/><path d="M12 8V4"/><circle cx="12" cy="3" r="1"/><circle cx="9" cy="14" r="1.2" fill="currentColor"/><circle cx="15" cy="14" r="1.2" fill="currentColor"/><path d="M2 13v3M22 13v3"/></svg>
                <span @class(['ws-badge', 'hidden' => $mentor['remaining'] === null]) dir="ltr" aria-hidden="true" data-mentor-left>{{ $mentor['remaining'] }}</span>
                <span @class(['ws-last-dot', 'hidden' => ! $hasLastAnswer]) aria-hidden="true" data-mentor-last-dot></span>
            </button>
        </div>

        <button type="button" data-ai="explain" aria-disabled="true" title="{{ __('ai.explain_tooltip') }}" aria-describedby="ws-ai-explain-tip" aria-controls="ws-ai-card" class="ws-btn ws-ai-btn inline-flex shrink-0">
            <span class="hidden ws-spin" aria-hidden="true" data-ai-spinner></span>
            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" data-ai-icon><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
            <span class="ws-ai-text">{{ __('ai.explain') }}</span>
        </button>
        <span id="ws-ai-explain-tip" class="sr-only" data-ai-explain-tip>{{ __('ai.explain_tooltip') }}</span>
        <button type="button" data-ai="hint" title="{{ __('ai.hint') }}" aria-controls="ws-ai-card" class="ws-btn ws-ai-btn inline-flex shrink-0">
            <span class="hidden ws-spin" aria-hidden="true" data-ai-spinner></span>
            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" data-ai-icon><path d="M9 18h6"/><path d="M10 22h4"/><path d="M12 2a7 7 0 0 0-4 12.7c.6.5 1 1.3 1 2.3h6c0-1 .4-1.8 1-2.3A7 7 0 0 0 12 2z"/></svg>
            <span class="ws-ai-text">{{ __('ai.hint') }}</span>
        </button>

        <button type="button" data-primary data-mode="check" class="ws-btn ws-btn-primary inline-flex shrink-0">
            <span class="hidden ws-spin" aria-hidden="true" data-ai-spinner></span>
            <span class="hidden sm:contents"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" data-primary-icon><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg></span>
            <span data-primary-text>{{ __('workspace.check_my_work') }}</span>
        </button>

        @if ($progress->isCompleted())
            <a href="{{ $roadmapUrl }}" class="ws-btn ws-btn-primary hidden shrink-0" data-finish>
                {{ __('workspace.focus.close') }}
            </a>
        @else
            <form method="POST" action="{{ route('stage-progress.complete', $progress) }}" class="hidden shrink-0" data-complete-form data-finish>
                @csrf
                <span class="sr-only" data-complete-hint>{{ __('workspace.complete_hint') }}</span>
                <button type="submit" disabled data-complete class="ws-btn ws-btn-primary inline-flex">
                    <span data-complete-text>{{ __('workspace.complete') }}</span>
                </button>
            </form>
        @endif
    </div>
</div>

</div>

<script type="application/json" id="workspace-config">@json($config)</script>
<script src="{{ asset('js/code-check.js') }}?v={{ filemtime(public_path('js/code-check.js')) }}"></script>
{{-- The files main.js imports get a version too, so a learner never runs an old copy after an update --}}
@php
    $importMap = ['imports' => collect(['js/workspace/preview.js', 'js/workspace/mentor.js', 'js/workspace/todo-chip.js', 'js/workspace/mistake.js', 'js/workspace/robot-menu.js', 'js/workspace/pictures.js', 'js/workspace/pictures-rewrite.js', 'js/workspace/drop-overlay.js', 'js/editor/monaco-theme.js', 'js/editor/highlight.js', 'js/editor/colored-textarea.js'])
        ->mapWithKeys(fn ($file) => [asset($file) => asset($file).'?v='.filemtime(public_path($file))])->all()];
@endphp
<script type="importmap">@json($importMap)</script>
<script type="module" src="{{ asset('js/workspace/main.js') }}?v={{ filemtime(public_path('js/workspace/main.js')) }}"></script>
@endsection
