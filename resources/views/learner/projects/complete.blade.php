@extends('layouts.project')

{{--
    "Your website is ready": opened by the last stage, and by the last step of a finished roadmap.
    The browser frame holds a drawing, never the learner's code: "View full screen" and "Open my website" open
    the real website on a page of its own.
    One page with three states: draft, live and stale (published, then changed: visitors see the older version).
    "Deploy Project" and "Update my website" run in the background and only show or hide the [data-when] parts
    (the states a part shows in). The title, the sentence and the layout never change.
    The page does not scroll at 1366x650 (4rem + 1px is the header and its border): the frame gives up height first.
--}}
@php
    $focus = 'focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#935073]';
    $primaryButton = 'inline-flex min-h-[44px] items-center justify-center gap-2 rounded-lg bg-[#502D55] px-4 text-[15px] font-semibold text-white transition-colors hover:bg-[#3D2143] sm:px-6 '.$focus;
    $outlineButton = 'inline-flex min-h-[44px] items-center justify-center rounded-lg border border-[#CDB9C7] bg-white px-4 text-[15px] font-semibold text-[#502D55] transition-colors hover:border-[#935073] hover:text-[#935073] sm:px-6 '.$focus;
    $when = fn (string ...$states): string => in_array($siteState, $states, true) ? '' : 'hidden';
    $fix = session('publish-fix');
    // Not written inside @json(): Blade cuts a longer list at its commas
    $texts = ['live' => __('project.complete.toast'), 'updated' => __('project.complete.toast_updated'), 'copied' => __('project.complete.copied'), 'failed' => __('project.complete.failed')];
@endphp

@section('title', __('catalog.templates.'.$project->template->slug.'.name').' | '.__('project.complete.page_title'))
@section('back', route('projects.show', $project))
@section('no_footer', true)

@section('content')
{{-- Right after the last stage: the "Stage complete" dialog with its certificate (no "Next stage") --}}
@if (session('stage-completed'))
    <x-roadmap.stage-completed :project="$project" :completed-progress-id="session('stage-completed')" />
@endif
<div class="bg-white">
<div class="mx-auto flex h-[calc(100dvh-4rem-1px)] min-h-[540px] w-full max-w-[640px] flex-col items-center justify-center px-4 py-3 text-center">
    <p class="shrink-0 text-xs font-semibold uppercase tracking-[0.18em] text-[#502D55] rtl:text-sm rtl:tracking-normal">{{ __('project.complete.page_title') }}</p>
    <h1 class="mt-1 shrink-0 text-balance font-serif text-3xl font-medium leading-tight text-[#2B1730] sm:text-4xl">{{ __('project.complete.title') }}</h1>

    <p class="mt-1.5 shrink-0 text-balance text-[15px] leading-6 text-[#6E5B70]">{{ __('project.complete.well_done', ['name' => Str::before(trim(auth()->user()->name), ' ')]) }}</p>

    <div class="relative mt-4 flex min-h-[150px] w-full shrink grow-0 basis-[264px] sm:w-[400px]">
        <div class="flex min-w-0 flex-1 flex-col overflow-hidden rounded-xl border border-[#CDB9C7] bg-white shadow-[0_12px_32px_-8px_rgba(80,45,85,0.28)]" data-site-window>
            <div class="flex h-9 shrink-0 items-center gap-2.5 bg-[#F2ECF3] px-3">
                <span class="flex shrink-0 gap-1.5" aria-hidden="true">
                    <span class="h-2 w-2 rounded-full bg-[#CDB9C7]"></span>
                    <span class="h-2 w-2 rounded-full bg-[#CDB9C7]"></span>
                    <span class="h-2 w-2 rounded-full bg-[#CDB9C7]"></span>
                </span>
                <p class="min-w-0 truncate rounded-full bg-white px-3 text-xs leading-6 text-[#6E5B70]" dir="ltr" title="{{ $siteUrl }}" data-site-address>{{ Str::after($siteUrl, '://') }}</p>
                <span class="shrink-0 rounded-md bg-[#DCFCE7] px-1.5 text-xs font-semibold leading-5 text-[#166534] {{ $when('live', 'stale') }}" data-when="live stale" data-live-badge>{{ __('project.complete.live') }}</span>
                <span class="ms-auto flex shrink-0 items-center gap-1">
                    <button type="button" class="h-9 rounded-lg px-1 text-xs font-semibold text-[#502D55] transition-colors hover:text-[#935073] {{ $focus }} {{ $when('live', 'stale') }}" data-when="live stale" data-copy-link>{{ __('project.complete.copy_link') }}</button>
                    {{-- Only the icon on a phone and next to "Copy link", so the address stays readable --}}
                    <a href="{{ route('projects.site', $project) }}" target="_blank" rel="noopener" class="inline-flex h-9 min-w-[28px] items-center justify-center gap-1.5 rounded-lg px-1 text-xs font-semibold text-[#502D55] transition-colors hover:text-[#935073] {{ $focus }}" aria-label="{{ __('project.complete.full_screen') }}" title="{{ __('project.complete.full_screen') }}" data-full-screen>
                        <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 3H3v5M16 3h5v5M8 21H3v-5M16 21h5v-5"/></svg>
                        <span class="{{ $when('draft') }}" data-when="draft"><span class="hidden sm:inline">{{ __('project.complete.full_screen') }}</span></span>
                    </a>
                </span>
            </div>

            {{-- The drawing: navigation, hero, three cards, closing section (and a footer on the landing page) --}}
            <div class="flex min-h-0 flex-1 flex-col gap-2 p-3" aria-hidden="true" data-site-skeleton>
                <div class="min-h-0 flex-[10] rounded bg-[#F2ECF3]"></div>
                <div class="min-h-0 flex-[54] rounded bg-[#FFFDE7]"></div>
                <div class="flex min-h-0 flex-[30] gap-2">
                    <div class="flex-1 rounded bg-[#F2ECF3]"></div>
                    <div class="flex-1 rounded bg-[#F2ECF3]"></div>
                    <div class="flex-1 rounded bg-[#F2ECF3]"></div>
                </div>
                <div class="min-h-0 flex-[20] rounded bg-[purple]"></div>
                @if ($project->template->slug === 'landing-page')
                    <div class="min-h-0 flex-[8] rounded bg-[#2A1630]" data-skeleton-footer></div>
                @endif
            </div>
        </div>

        <dl class="absolute -bottom-4 -end-2 flex gap-4 rounded-xl bg-[#502D55] px-4 py-2 text-start shadow-[0_8px_20px_-6px_rgba(80,45,85,0.45)] sm:-end-12" data-site-stats>
            @foreach (['stages' => $stagesCount, 'lines' => $linesCount] as $label => $number)
                <div class="flex flex-col-reverse">
                    <dt class="text-xs leading-4 text-[#F8F4E9]">{{ __('project.complete.'.$label) }}</dt>
                    <dd class="text-lg font-semibold leading-6 text-white">{{ $number }}</dd>
                </div>
            @endforeach
        </dl>
    </div>

    <div class="mt-8 flex w-full shrink-0 flex-wrap items-center justify-center gap-3">
        <a href="{{ $siteUrl }}" target="_blank" rel="noopener" class="{{ $primaryButton }} {{ $when('live') }}" data-when="live" data-site-open>{{ __('project.complete.open') }}</a>
        <form method="POST" action="{{ route('projects.publish', $project) }}" class="{{ $when('draft', 'stale') }}" data-when="draft stale" data-site-form>
            @csrf
            <button type="submit" class="{{ $primaryButton }}" data-publish>
                <span class="{{ $when('draft') }}" data-when="draft">{{ __('project.complete.publish') }}</span>
                <span class="{{ $when('stale') }}" data-when="stale" data-update>{{ __('project.complete.update') }}</span>
                <svg class="h-4 w-4 rtl:-scale-x-100" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M21.5 2.5c-5.6-.4-9.8 1.3-12.7 5.2H5.3L2.5 12l4.2.5 4.8 4.8.5 4.2 4.3-2.8v-3.5c3.9-2.9 5.6-7.1 5.2-12.7ZM15.5 10.5a2 2 0 1 0 0-4 2 2 0 0 0 0 4Z"/><path d="M6 15.5c-1.800.6-2.800 2.500-3 5.500 3-.2 4.900-1.200 5.500-3Z"/></svg>
            </button>
        </form>
        {{-- Next to "Update my website", the open button is the second one --}}
        <a href="{{ $siteUrl }}" target="_blank" rel="noopener" class="{{ $outlineButton }} {{ $when('stale') }}" data-when="stale" data-site-open="older">{{ __('project.complete.open') }}</a>
        <a href="{{ route('learner.dashboard') }}" class="{{ $outlineButton }}">{{ __('project.complete.dashboard') }}</a>
    </div>

    {{-- Keeps its height when it is empty, so an error does not move the page --}}
    <div class="mt-2 min-h-[24px] shrink-0">
        <p class="text-balance text-sm font-medium leading-6 text-[#2B1730] {{ $when('stale') }}" data-when="stale" data-stale-note>{{ __('project.complete.older_version') }}</p>
        <p class="text-sm font-medium leading-6 text-[#B91C1C] {{ $fix ? '' : 'hidden' }}" role="alert" data-publish-error>
            <a @if ($fix) href="{{ $fix['url'] }}" @endif class="transition-colors hover:text-[#502D55] {{ $focus }}">{{ $fix['message'] ?? '' }}</a>
        </p>
    </div>
</div>
</div>

{{-- The live region is always there, so screen readers announce the text when it changes --}}
<div class="pointer-events-none fixed inset-x-0 top-20 z-50 flex sm:top-3 justify-center px-4" role="status">
    <p class="rounded-lg bg-[#2A1630] px-4 py-2.5 text-sm font-medium text-white shadow-lg {{ session('published') ? '' : 'hidden' }}" data-toast>{{ session('published') ? __('project.complete.toast') : '' }}</p>
</div>

<script>
    (() => {
        const text = @json($texts);
        const find = (selector) => document.querySelector(selector);
        const toast = find('[data-toast]');
        const error = find('[data-publish-error]');
        const address = find('[data-site-address]');
        const open = find('[data-site-open]');
        const copy = find('[data-copy-link]');
        const form = find('[data-site-form]');
        let toastTimer = null;
        let copyTimer = null;
        let busy = false;
        let state = @json($siteState);

        const hideToast = () => {
            clearTimeout(toastTimer);
            toast.classList.add('hidden');
            toast.textContent = '';
        };
        const hideToastLater = () => {
            clearTimeout(toastTimer);
            toastTimer = setTimeout(hideToast, 3000);
        };
        const showToast = (message) => {
            toast.textContent = message;
            toast.classList.remove('hidden');
            hideToastLater();
        };
        const showError = (message, url = null) => {
            const link = error.querySelector('a');
            link.textContent = message;
            url ? link.setAttribute('href', url) : link.removeAttribute('href');
            error.classList.toggle('hidden', message === '');
        };
        const show = ({ live, url }) => {
            address.textContent = url.replace(/^https?:\/\//, '');
            address.title = url;
            document.querySelectorAll('[data-site-open]').forEach((link) => {
                link.href = url;
            });
            state = live ? 'live' : 'draft';
            document.querySelectorAll('[data-when]').forEach((part) => {
                part.classList.toggle('hidden', ! part.dataset.when.split(' ').includes(state));
            });
        };

        // "Deploy Project" and "Update my website"
        form.addEventListener('submit', async (event) => {
            event.preventDefault();

            if (busy) {
                return;
            }

            busy = true;
            form.setAttribute('aria-busy', 'true');
            showError('');
            hideToast();

            try {
                const response = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' } });
                const data = await response.json();

                if (data.redirect) {
                    window.location.assign(data.redirect);
                } else if (data.fix) {
                    showError(data.fix.message, data.fix.url);
                } else if (! response.ok) {
                    throw new Error(response.status);
                } else {
                    const message = state === 'stale' ? text.updated : text.live;
                    show(data);
                    showToast(message);
                    // The button that was pressed is gone: the keyboard goes on from the button in its place
                    open.focus();
                }
            } catch {
                showError(text.failed);
            } finally {
                busy = false;
                form.removeAttribute('aria-busy');
            }
        });

        // navigator.clipboard only exists on https and localhost
        const copyOldWay = () => {
            const field = document.createElement('textarea');
            field.value = open.href;
            document.body.append(field);
            field.select();
            const done = document.execCommand('copy');
            field.remove();

            return done ? Promise.resolve() : Promise.reject(new Error('copy failed'));
        };
        const copyLabel = copy.textContent;

        copy.setAttribute('aria-live', 'polite');
        copy.addEventListener('click', () => {
            (navigator.clipboard ? navigator.clipboard.writeText(open.href) : copyOldWay()).then(() => {
                copy.textContent = text.copied;
                clearTimeout(copyTimer);
                copyTimer = setTimeout(() => {
                    copy.textContent = copyLabel;
                }, 1500);
            }, () => {});
        });

        // Deployed without JavaScript first: the page came with the toast
        hideToastLater();
    })();
</script>
@endsection
