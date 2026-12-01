@extends('layouts.project')

@php
    $titleKey = 'catalog.stages.' . $stage->partSlug();
    $partTitle = Lang::has($titleKey) ? __($titleKey) : $stage->title;
    $tabLabels = [
        'html' => __('workspace.html'),
        'css' => __('workspace.css'),
        'js' => __('workspace.javascript'),
    ];
    $guideUrl = $stage->pair ? route('stage-guide.show', [$project, $stage->pair]) : null;
    $workspaceErrors = $errors->get('workspace');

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
            'saving' => __('workspace.saving'),
            'saved' => __('workspace.saved'),
            'saveFailed' => __('workspace.save_failed'),
            'checking' => __('workspace.checking'),
            'verifyFailed' => __('workspace.verify_failed'),
            'resetConfirm' => __('workspace.reset_confirm'),
            'noChecks' => __('workspace.no_checks'),
            'tabsPassed' => __('workspace.tabs_passed', ['done' => '__DONE__', 'total' => '__TOTAL__']),
            'tabLocked' => __('workspace.tab_locked'),
            'tabPassed' => __('workspace.tab_passed'),
            'tabNotPassed' => __('workspace.tab_not_passed'),
        ],
    ];
@endphp

@section('title', $partTitle)
@section('back', route('projects.show', $project))

@section('no_footer', '1')

@section('content')
{{--
    Workspace: task | editor | preview + checklist. Kept calm for beginners: brand colours only,
    one dark surface (the editor, same "Dusk" code theme as the guide: public/css/code-theme.css),
    everything else light with soft borders.
--}}
<style>
    .ws-editor-host { height: 28rem; }
    @media (min-width: 1024px) { .ws-editor-host { height: calc(100vh - 15rem); min-height: 26rem; } }
    .ws-tab[aria-selected="true"] { background: #fff; color: #2B1730; box-shadow: 0 1px 2px rgb(43 23 48 / .08), 0 0 0 1px #ECE4DC; }
    .ws-tab[aria-disabled="true"] { cursor: not-allowed; opacity: .5; }
</style>

<div class="mx-auto max-w-[1600px] px-4 pb-28 pt-6 text-[#2B1730] lg:px-6" data-workspace>
    @if ($workspaceErrors)
        <div class="mb-5 rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800" role="alert" data-complete-errors>
            <p class="font-semibold">{{ __('workspace.complete_failed') }}</p>
            <ul class="mt-2 list-disc space-y-1 ps-5">
                @foreach ($workspaceErrors as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid gap-5 lg:grid-cols-[18rem_minmax(0,1fr)_minmax(0,1fr)]">
        {{-- 1. The task: numbered steps, nothing else --}}
        <aside class="flex flex-col rounded-2xl border border-[#ECE4DC] bg-white p-6" aria-labelledby="ws-title">
            <h1 id="ws-title" class="font-serif text-[1.75rem] leading-tight text-[#2B1730]">{{ $partTitle }}</h1>
            <h2 class="mt-6 text-sm font-semibold text-[#935073]">{{ __('workspace.instructions') }}</h2>
            <ol class="mt-3 space-y-4 text-[15px] leading-7" data-instructions>
                @foreach ($build->instructions() as $instruction)
                    <li class="flex gap-3">
                        <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#F6DBC0]/70 text-xs font-semibold tabular-nums text-[#502D55]" aria-hidden="true">{{ $loop->iteration }}</span>
                        <span>{{ $instruction }}</span>
                    </li>
                @endforeach
            </ol>
            @if ($guideUrl)
                <div class="mt-auto pt-8">
                    <a href="{{ $guideUrl }}" class="flex min-h-[44px] items-center gap-3 rounded-xl bg-[#F8F4E9] px-4 py-3 text-sm font-medium text-[#502D55] hover:bg-[#F6DBC0]/50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#935073]" data-open-guide>
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>
                        <span><span class="block text-xs font-normal text-[#6E5B70]">{{ __('workspace.need_help') }}</span>{{ __('workspace.open_guide') }}</span>
                    </a>
                </div>
            @endif
        </aside>

        {{-- 2. Editor --}}
        <section class="flex min-w-0 flex-col rounded-2xl border border-[#ECE4DC] bg-white p-3" aria-label="{{ __('workspace.code_editor') }}">
            <div class="flex flex-wrap items-center justify-between gap-2 px-1">
                <div class="flex gap-1 rounded-xl bg-[#F8F4E9] p-1" role="tablist" aria-label="{{ __('workspace.tabs_label') }}">
                    @foreach ($tabs as $index => $tab)
                        <button type="button" role="tab" id="ws-tab-{{ $tab }}" class="ws-tab flex min-h-[40px] items-center gap-2 rounded-lg px-3.5 text-sm font-medium text-[#6E5B70] focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#935073]"
                            data-tab="{{ $tab }}" aria-controls="ws-panel-{{ $tab }}"
                            aria-selected="{{ $index === 0 ? 'true' : 'false' }}"
                            aria-disabled="{{ $index === 0 ? 'false' : 'true' }}"
                            @if ($index > 0) title="{{ __('workspace.tab_locked') }}" @endif>
                            <span data-tab-icon="{{ $tab }}" class="flex h-4 w-4 items-center justify-center" aria-hidden="true">
                                @if ($index > 0)
                                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="currentColor"><path d="M17 8h-1V6a4 4 0 0 0-8 0v2H7a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-9a2 2 0 0 0-2-2zm-7-2a2 2 0 0 1 4 0v2h-4V6z"/></svg>
                                @else
                                    <span class="h-2.5 w-2.5 rounded-full" style="background: var(--code-dot-{{ $tab }})"></span>
                                @endif
                            </span>
                            {{ $tabLabels[$tab] }}
                            <span class="sr-only" data-tab-status="{{ $tab }}">{{ $index > 0 ? __('workspace.tab_locked') : __('workspace.tab_not_passed') }}</span>
                        </button>
                    @endforeach
                </div>
                <div class="flex items-center gap-2">
                    <span class="text-xs text-[#6E5B70]" role="status" aria-live="polite" data-save-status></span>
                    <button type="button" class="inline-flex min-h-[40px] items-center gap-1.5 rounded-lg px-3 text-xs font-medium text-[#6E5B70] hover:bg-[#F8F4E9] hover:text-[#502D55] focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#935073]" data-reset-tab>
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/></svg>
                        {{ __('workspace.reset_tab') }}
                    </button>
                </div>
            </div>

            <p class="mt-2 hidden rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800" role="alert" data-save-error></p>
            <p class="mt-2 hidden rounded-lg bg-[#F8F4E9] px-3 py-2 text-xs text-[#6E5B70]" data-editor-fallback-note>{{ __('workspace.editor_fallback') }}</p>

            {{-- The editor is always left-to-right, even on Arabic pages --}}
            <div class="ws-editor-host relative mt-3 overflow-hidden rounded-xl bg-[#2A1630] text-left" dir="ltr" data-editor-host>
                @foreach ($tabs as $index => $tab)
                    <div id="ws-panel-{{ $tab }}" role="tabpanel" aria-labelledby="ws-tab-{{ $tab }}" data-panel="{{ $tab }}" @class(['h-full', 'hidden' => $index > 0])>
                        <textarea class="code-font h-full w-full resize-none border-0 bg-[#2A1630] p-4 text-[15px] leading-[1.7] text-[#F3ECE4] focus:ring-0"
                            dir="ltr" spellcheck="false" autocapitalize="off" autocomplete="off"
                            aria-label="{{ __('workspace.editor_label', ['tab' => $tabLabels[$tab]]) }}"
                            data-fallback="{{ $tab }}">{{ $code[$tab] }}</textarea>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- 3. Preview + checklist --}}
        <section class="flex min-w-0 flex-col gap-5" aria-label="{{ __('workspace.live_preview') }}">
            <div class="overflow-hidden rounded-2xl border border-[#ECE4DC] bg-white">
                <div class="flex items-center gap-3 border-b border-[#ECE4DC] bg-[#F8F4E9] px-4 py-2.5">
                    <span class="flex gap-1.5" aria-hidden="true">
                        <span class="h-2.5 w-2.5 rounded-full bg-[#E9B8C9]"></span>
                        <span class="h-2.5 w-2.5 rounded-full bg-[#F6DBC0]"></span>
                        <span class="h-2.5 w-2.5 rounded-full bg-[#CFE6D6]"></span>
                    </span>
                    <p class="text-sm font-medium text-[#2B1730]">{{ __('workspace.live_preview') }}</p>
                    <span class="ms-auto text-xs text-[#6E5B70]">{{ __('workspace.preview_hint') }}</span>
                </div>
                <iframe sandbox="allow-scripts" title="{{ __('workspace.live_preview') }}" class="h-72 w-full bg-white lg:h-80" data-preview></iframe>
                <p class="hidden border-t border-amber-100 bg-amber-50 px-4 py-2 text-sm text-amber-800" role="alert" data-js-error>{{ __('workspace.js_error') }}</p>
            </div>

            <div class="rounded-2xl border border-[#ECE4DC] bg-white p-5">
                <h2 class="font-serif text-xl text-[#2B1730]">{{ __('workspace.checks_title') }}</h2>
                <p class="mt-1 text-xs text-[#6E5B70]" aria-live="polite" data-verify-status>{{ __('workspace.checking') }}</p>
                <ul class="mt-3 space-y-2 text-sm" data-checks aria-live="polite"></ul>
            </div>
        </section>
    </div>
</div>

{{-- Bottom bar: overall progress + Complete --}}
<div class="fixed inset-x-0 bottom-0 z-30 border-t border-[#ECE4DC] bg-white/95 backdrop-blur">
    <div class="mx-auto flex max-w-[1600px] flex-wrap items-center justify-between gap-3 px-4 py-3 lg:px-6">
        <div class="flex min-w-0 items-center gap-3">
            <div class="h-2 w-32 overflow-hidden rounded-full bg-[#ECE4DC]" aria-hidden="true">
                <div class="h-full w-0 rounded-full bg-[#502D55] transition-[width] duration-500 motion-reduce:transition-none" data-progress-bar></div>
            </div>
            <p class="text-sm font-medium text-[#2B1730]" role="status" data-progress-text>
                {{ __('workspace.tabs_passed', ['done' => 0, 'total' => count($tabs)]) }}
            </p>
        </div>

        @if ($progress->isCompleted())
            <p class="text-sm text-emerald-700" data-completed-note>{{ __('workspace.completed_note') }}</p>
        @else
            <form method="POST" action="{{ route('stage-progress.complete', $progress) }}" class="flex items-center gap-3" data-complete-form>
                @csrf
                <span class="hidden text-xs text-[#6E5B70] sm:inline" data-complete-hint>{{ __('workspace.complete_hint') }}</span>
                <button type="submit" disabled data-complete
                    class="inline-flex min-h-[44px] items-center gap-2 rounded-xl bg-[#502D55] px-6 text-sm font-semibold text-white hover:bg-[#3D2143] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#935073] disabled:cursor-not-allowed disabled:bg-[#ECE4DC] disabled:text-[#6E5B70]">
                    {{ __('workspace.complete') }}
                </button>
            </form>
        @endif
    </div>
</div>

<script type="application/json" id="workspace-config">@json($config)</script>
<script type="module" src="{{ asset('js/workspace/main.js') }}"></script>
@endsection
