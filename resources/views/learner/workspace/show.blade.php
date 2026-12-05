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

    // One instruction per step (in tab order); any extra lines belong to the last step
    $instructions = $build->instructions();
    $stepTexts = collect($tabs)->mapWithKeys(fn (string $tab, int $index) => [
        $tab => $index === $lastIndex ? array_slice($instructions, $index) : array_filter([$instructions[$index] ?? null]),
    ]);

    // Everything main.js needs. Check results are NOT here: they always come from the server.
    $config = [
        'tabs' => $tabs,
        'code' => array_intersect_key($code, array_flip($tabs)),
        'starter' => collect($tabs)->mapWithKeys(fn (string $tab) => [$tab => $build->starterFor($tab)])->all(),
        'saveUrl' => route('stage-progress.save', $progress),
        'verifyUrl' => route('stage-progress.verify', $progress),
        'monacoBase' => 'https://cdn.jsdelivr.net/npm/monaco-editor@0.52.2/min',
        'labels' => [
            'tabs' => $tabLabels,
            'files' => $fileNames,
            'saving' => __('workspace.saving'),
            'saved' => __('workspace.saved'),
            'saveFailed' => __('workspace.save_failed'),
            'checking' => __('workspace.checking'),
            'verifyFailed' => __('workspace.verify_failed'),
            'resetConfirm' => __('workspace.reset_confirm'),
            'noChecks' => __('workspace.no_checks'),
            'stepOf' => __('workspace.focus.step_of', ['current' => '__CURRENT__', 'total' => '__TOTAL__']),
            'todoNext' => __('workspace.focus.todo_next', ['item' => '__ITEM__']),
            'todoCount' => __('workspace.focus.todo_count', ['done' => '__DONE__', 'total' => '__TOTAL__']),
            'stepDone' => __('workspace.focus.step_done', ['file' => '__FILE__']),
            'allDone' => __('workspace.focus.all_done'),
            'checkWork' => __('workspace.check_my_work'),
            'next' => __('workspace.focus.next', ['file' => '__FILE__']),
            'tabLocked' => __('workspace.tab_locked'),
            'tabPassed' => __('workspace.tab_passed'),
            'editor' => collect($tabs)->mapWithKeys(fn (string $tab) => [$tab => __('workspace.editor_label', ['tab' => $fileNames[$tab]])])->all(),
            'tabNotPassed' => __('workspace.tab_not_passed'),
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

    /* File tabs: the open one is underlined in plum */
    .ws-file { box-shadow: inset 0 -2px 0 transparent; }
    .ws-file[aria-selected="true"] { color: #2B1730; background: #fff; box-shadow: inset 0 -2px 0 #502D55; }
    .ws-file[aria-disabled="true"] { cursor: not-allowed; }
    .ws-file[data-passed] [data-tab-icon] { color: #502D55; }

    /* Code | Result switch (phones) */
    .ws-view[aria-pressed="true"] { background: #fff; color: #2B1730; box-shadow: 0 1px 2px rgb(43 23 48 / .1); }

    /* To-do dots: an outlined ring until done, then filled plum */
    .ws-dot-todo { background: transparent; box-shadow: inset 0 0 0 1.5px #935073; }
    .ws-dot-done { background: #502D55; }

    /* A code sample moves to the next line as one piece; it only breaks inside when it is wider than the card */
    [data-todo-panel] code { display: inline-block; max-width: 100%; vertical-align: top; overflow-wrap: anywhere; text-align: left; }
    [data-todo-toggle] code { white-space: nowrap; }

    /* Bottom bar: the next to-do line while the list is closed, the count while it is open (phones: always the count) */
    [data-todo-count] { display: none; }
    [data-todo-toggle][aria-expanded="true"] [data-todo-count] { display: block; }
    [data-todo-toggle][aria-expanded="true"] [data-todo-message] { display: none; }
    @media (max-width: 639.98px) {
        [data-todo-count] { display: block; }
        [data-todo-message] { display: none; }
    }

    @media (prefers-reduced-motion: no-preference) {
        .ws-pop { animation: ws-pop .45s cubic-bezier(.3, 1.6, .5, 1); }
        @keyframes ws-pop { from { transform: scale(.4); opacity: .3; } to { transform: none; opacity: 1; } }
        [data-todo-panel]:not(.hidden) { animation: ws-rise .2s ease-out; }
        @keyframes ws-rise { from { transform: translateY(-6px); opacity: 0; } to { transform: none; opacity: 1; } }
        .ws-check, .ws-dot-todo, .ws-dot-done { transition: background-color .25s ease-out, color .25s ease-out, box-shadow .25s ease-out; }
    }
</style>

<div class="ws-page flex flex-col overflow-hidden">

{{-- ───────── Header: back, logo, "Project | Stage", save status, guide, language ───────── --}}
<header class="z-30 shrink-0 border-b border-[#ECE4DC] bg-white">
    <div class="flex h-14 items-center gap-2 px-2 sm:gap-3 sm:px-5">
        <a href="{{ $roadmapUrl }}" aria-label="{{ __('workspace.focus.close') }}" title="{{ __('workspace.focus.close') }}"
            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg text-[#6E5B70] transition-colors hover:bg-[#F8F4E9] hover:text-[#502D55] focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#935073]">
            <svg class="h-5 w-5 rtl:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
        </a>
        <x-ui.logo :href="auth()->user()->dashboardUrl()" class="hidden shrink-0 text-xl text-[#502D55] sm:inline-flex" />
        <span class="hidden h-7 w-px bg-[#ECE4DC] sm:block" aria-hidden="true"></span>
        <h1 class="min-w-0 truncate text-sm text-[#2B1730] sm:text-[15px]" data-workspace-title><span class="sr-only sm:not-sr-only"><span class="font-medium text-[#6E5B70]">{{ $projectLabel }}</span> | </span><span class="font-semibold">{{ $partTitle }}</span></h1>

        <div class="ms-auto flex shrink-0 items-center gap-1 sm:gap-3">
            <span class="inline-flex items-center gap-1.5 text-xs text-[#6E5B70]" title="{{ __('workspace.saved') }}">
                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.5 19H9a7 7 0 1 1 6.71-9h1.79a4.5 4.5 0 1 1 0 9z"/><path d="m9.5 14 2 2 3.5-3.5"/></svg>
                <span class="sr-only sm:not-sr-only" role="status" aria-live="polite" data-save-status>{{ __('workspace.saved') }}</span>
            </span>
            @if ($guideUrl)
                <a href="{{ $guideUrl }}" title="{{ __('workspace.open_guide') }}" data-open-guide
                    class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center gap-2 rounded-lg border border-[#ECE4DC] px-2.5 text-sm font-semibold text-[#502D55] transition-colors hover:border-[#935073] hover:text-[#935073] focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#935073] sm:px-3">
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>
                    <span class="hidden sm:inline" aria-hidden="true">{{ __('workspace.focus.guide') }}</span>
                    <span class="sr-only">{{ __('workspace.open_guide') }}</span>
                </a>
            @endif
            <x-layout.language-switcher class="shrink-0" />
        </div>
    </div>
</header>

@if ($workspaceErrors || $progress->isCompleted())
    <div class="max-h-[30vh] shrink-0 overflow-y-auto border-b border-[#ECE4DC] bg-white px-3 py-3 sm:px-5">
        @if ($workspaceErrors)
            <div class="rounded-xl border border-[#B91C1C]/30 bg-white p-3 text-sm text-[#B91C1C]" role="alert" data-complete-errors>
                <p class="font-semibold">{{ __('workspace.complete_failed') }}</p>
                <ul class="mt-1 list-disc space-y-1 ps-5">
                    @foreach ($workspaceErrors as $message)
                        <li>{{ \App\Support\GuideText::format($message) }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        @if ($progress->isCompleted())
            <p class="rounded-xl bg-[#F6DBC0]/60 px-3 py-2 text-sm font-medium text-[#2B1730]" data-completed-note>{{ __('workspace.completed_note') }}</p>
        @endif
    </div>
@endif

{{-- Phones: one pane at a time --}}
<div class="flex shrink-0 gap-1 border-b border-[#ECE4DC] bg-[#F8F4E9] p-1.5 lg:hidden" role="group" aria-label="{{ __('workspace.focus.view') }}">
    <button type="button" class="ws-view min-h-[44px] flex-1 rounded-md px-3 text-sm font-semibold text-[#6E5B70] focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#935073]" aria-pressed="true" data-view="code">{{ __('workspace.focus.view_code') }}</button>
    <button type="button" class="ws-view min-h-[44px] flex-1 rounded-md px-3 text-sm font-semibold text-[#6E5B70] focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#935073]" aria-pressed="false" data-view="result">{{ __('workspace.focus.view_result') }}</button>
</div>

<div class="flex min-h-0 flex-1 flex-col lg:grid lg:grid-cols-2 lg:grid-rows-[auto_minmax(0,1fr)]" data-workspace>
    {{-- ───────── To-do list: above the preview (phones: above the pane), never over the code ───────── --}}
    <section id="ws-todo" class="hidden shrink-0 border-b border-[#ECE4DC] bg-white lg:col-start-2 lg:row-start-1 lg:border-b-0 lg:bg-[#F8F4E9] lg:px-5 lg:pt-5"
        role="region" aria-labelledby="ws-todo-title" data-todo-panel>
        <div class="max-h-[34vh] overflow-y-auto px-4 py-3 lg:max-h-[42vh] lg:rounded-xl lg:border lg:border-[#ECE4DC] lg:bg-white lg:p-5">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs font-semibold text-[#935073] rtl:text-[13px]" data-step-label>{{ __('workspace.focus.step_of', ['current' => 1, 'total' => count($tabs)]) }} · <span dir="ltr">{{ $fileNames[$tabs[0]] }}</span></p>
                    <h2 id="ws-todo-title" tabindex="-1" class="mt-0.5 font-serif text-xl text-[#2B1730] focus:outline-none">{{ __('workspace.focus.todo') }}</h2>
                </div>
                <button type="button" aria-label="{{ __('workspace.focus.todo_hide') }}" title="{{ __('workspace.focus.todo_hide') }}" data-todo-close
                    class="-me-2 -mt-1 flex h-11 w-11 shrink-0 items-center justify-center rounded-lg text-[#6E5B70] transition-colors hover:bg-[#F8F4E9] hover:text-[#502D55] focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#935073]">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </button>
            </div>
            <div class="mt-1 space-y-1 text-[15px] leading-6 text-[#2B1730]" data-instructions>
                @foreach ($stepTexts as $tab => $texts)
                    @foreach ($texts as $text)
                        <p @class(['hidden' => $tab !== $tabs[0]]) data-step-text="{{ $tab }}">{{ \App\Support\GuideText::format($text) }}</p>
                    @endforeach
                @endforeach
            </div>
            <p class="mt-3 text-xs text-[#6E5B70] empty:hidden" aria-live="polite" data-verify-status>{{ __('workspace.checking') }}</p>
            <ul class="mt-2 space-y-2 text-[15px]" data-checks></ul>
        </div>
    </section>

    {{-- ───────── Code ───────── --}}
    <section class="flex min-h-0 min-w-0 flex-1 flex-col bg-[#2A1630] lg:col-start-1 lg:row-span-2 lg:row-start-1 lg:flex" aria-label="{{ __('workspace.code_editor') }}" data-pane="code">
        <div class="flex shrink-0 items-stretch border-b border-[#ECE4DC] bg-[#F8F4E9]">
            {{-- One file tab per step --}}
            <div class="flex min-w-0 flex-1" role="tablist" aria-label="{{ __('workspace.focus.steps') }}">
                @foreach ($tabs as $index => $tab)
                    <button type="button" role="tab" id="ws-tab-{{ $tab }}"
                        class="ws-file flex min-h-[48px] min-w-0 flex-1 items-center justify-center gap-2 px-2 font-mono text-[13px] font-semibold text-[#6E5B70] transition-colors hover:text-[#502D55] focus-visible:outline focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-[#935073] sm:px-4 lg:flex-none lg:justify-start"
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

            {{-- Reset acts on the open file, so it sits with the files --}}
            <button type="button" aria-label="{{ __('workspace.reset_tab') }}" title="{{ __('workspace.reset_tab') }}" class="inline-flex min-h-[44px] min-w-[44px] shrink-0 items-center justify-center gap-1.5 px-3 text-sm font-semibold text-[#502D55] transition-colors hover:bg-white hover:text-[#935073] focus-visible:outline focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-[#935073] sm:px-4" data-reset-tab>
                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/></svg>
                <span class="hidden xl:inline">{{ __('workspace.reset_tab') }}</span>
            </button>
        </div>

        <p class="hidden shrink-0 bg-white px-4 py-2 text-sm text-[#B91C1C]" role="alert" data-save-error></p>
        <p class="hidden shrink-0 bg-[#F8F4E9] px-4 py-2 text-sm text-[#6E5B70]" data-editor-fallback-note>{{ __('workspace.editor_fallback') }}</p>

        {{-- The editor is always left-to-right, even on Arabic pages --}}
        <div class="relative min-h-0 flex-1 overflow-hidden text-left" dir="ltr" data-editor-host>
            @foreach ($tabs as $index => $tab)
                <div id="ws-panel-{{ $tab }}" role="tabpanel" aria-labelledby="ws-tab-{{ $tab }}" data-panel="{{ $tab }}" @class(['h-full', 'hidden' => $index > 0])>
                    <textarea class="code-font h-full w-full resize-none border-0 bg-[#2A1630] p-4 text-[15px] leading-[1.7] text-[#F3ECE4] focus:ring-0"
                        dir="ltr" spellcheck="false" autocapitalize="off" autocomplete="off"
                        aria-label="{{ __('workspace.editor_label', ['tab' => $fileNames[$tab]]) }}"
                        data-fallback="{{ $tab }}">{{ $code[$tab] }}</textarea>
                </div>
            @endforeach
        </div>
    </section>

    {{-- ───────── Result ───────── --}}
    <section class="hidden min-h-0 min-w-0 flex-1 flex-col bg-[#F8F4E9] p-4 sm:p-5 lg:col-start-2 lg:row-start-2 lg:flex" aria-label="{{ __('workspace.live_preview') }}" data-pane="result">
        <div class="mb-3 flex shrink-0 items-center justify-between gap-3">
            <p class="flex items-center gap-2 text-xs font-semibold uppercase tracking-[0.08em] rtl:tracking-normal rtl:text-[13px] text-[#6E5B70]">
                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="4" width="20" height="13" rx="2"/><path d="M8 21h8M12 17v4"/></svg>
                {{ __('workspace.live_preview') }}
            </p>
            <span class="text-xs text-[#6E5B70] rtl:text-[13px]">{{ __('workspace.preview_hint') }}</span>
        </div>
        <div class="flex min-h-0 flex-1 flex-col overflow-hidden rounded-xl border border-[#ECE4DC] bg-white shadow-[0_8px_24px_rgb(43_23_48/0.08)]">
            <iframe sandbox="allow-scripts" title="{{ __('workspace.live_preview') }}" class="w-full flex-1 bg-white" data-preview></iframe>
            <p class="hidden border-t border-[#B91C1C]/20 bg-white px-4 py-2 text-sm text-[#B91C1C]" role="alert" data-js-error>{{ __('workspace.js_error') }}</p>
        </div>
    </section>
</div>

{{-- ───────── Bottom bar: the to-do summary and ONE button ───────── --}}
<div class="z-30 shrink-0 border-t border-[#ECE4DC] bg-white">
    <div class="flex h-[4.75rem] items-center gap-2 px-3 sm:gap-4 sm:px-5">
        <button type="button" aria-expanded="false" aria-controls="ws-todo" data-todo-toggle
            class="flex min-h-[48px] min-w-0 flex-1 items-center gap-2.5 rounded-xl px-1 text-start transition-colors hover:bg-[#F8F4E9] focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#935073] sm:gap-3 sm:px-2">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#502D55] text-white" aria-hidden="true">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
            </span>
            <span class="min-w-0 flex-1">
                <span class="flex items-center gap-2 whitespace-nowrap text-xs font-semibold uppercase tracking-[0.08em] rtl:tracking-normal rtl:text-[13px] text-[#6E5B70]">
                    <span class="truncate" data-todo-heading>{{ __('workspace.focus.todo') }}</span>
                    <span class="flex shrink-0 gap-1" data-todo-dots aria-hidden="true"></span>
                </span>
                <span class="truncate text-sm font-medium leading-5 text-[#2B1730]" data-todo-count>{{ __('workspace.checking') }}</span>
                <span class="block truncate text-sm font-medium leading-5 text-[#2B1730]" data-todo-message>{{ \App\Support\GuideText::format($stepTexts[$tabs[0]][0] ?? __('workspace.focus.todo')) }}</span>
            </span>
        </button>

        <button type="button" data-primary data-mode="check"
            class="inline-flex min-h-[48px] shrink-0 items-center gap-2 rounded-lg bg-[#502D55] px-4 text-[15px] font-semibold text-white transition-colors hover:bg-[#3D2143] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#935073] sm:px-6">
            <span class="hidden sm:contents"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" data-primary-icon><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg></span>
            <span data-primary-text>{{ __('workspace.check_my_work') }}</span>
        </button>

        @if ($progress->isCompleted())
            <a href="{{ $roadmapUrl }}" class="hidden min-h-[48px] shrink-0 items-center rounded-lg bg-[#502D55] px-4 text-[15px] font-semibold text-white transition-colors hover:bg-[#3D2143] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#935073] sm:px-6" data-finish>
                {{ __('workspace.focus.close') }}
            </a>
        @else
            <form method="POST" action="{{ route('stage-progress.complete', $progress) }}" class="hidden shrink-0" data-complete-form data-finish>
                @csrf
                <span class="sr-only" data-complete-hint>{{ __('workspace.complete_hint') }}</span>
                <button type="submit" disabled data-complete
                    class="inline-flex min-h-[48px] items-center rounded-lg bg-[#502D55] px-6 text-[15px] font-semibold text-white transition-colors hover:bg-[#3D2143] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#935073] disabled:cursor-not-allowed disabled:bg-[#ECE4DC] disabled:text-[#6E5B70] sm:px-8">
                    {{ __('workspace.complete') }}
                </button>
            </form>
        @endif
    </div>
</div>

</div>

<script type="application/json" id="workspace-config">@json($config)</script>
<script type="module" src="{{ asset('js/workspace/main.js') }}?v={{ filemtime(public_path('js/workspace/main.js')) }}"></script>
@endsection
