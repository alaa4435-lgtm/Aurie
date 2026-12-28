{{--
    "The full code" of a lesson with steps (included by lessons.blade.php).
      Locked (default, "Auto"): built from the steps; lesson-steps.js rebuilds it as they change.
      Unlocked ("Manual"): a code box the admin writes; the steps no longer change it.
    Sent as lesson_code[lesson] = the manual code, or empty for Auto (UpdateStageGuideRequest::lessonCodes()).
    $lesson: ContentManagementController::lessonRows(); $blockLabel, $ring from lessons.blade.php.
--}}
@php
    $manual = $lesson['steps']['manual'];
    $isManual = $manual !== '';
    $id = 'full-code-'.$lesson['key'];
    $modeButton = 'inline-flex h-7 items-center gap-1.5 rounded px-2.5 text-xs font-semibold text-[#F6DBC0] transition-colors hover:text-white aria-pressed:bg-[#F6DBC0] aria-pressed:text-[#502D55] focus:outline-none focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-[#F6DBC0] disabled:pointer-events-none disabled:opacity-40';
    $smallButton = 'inline-flex h-8 shrink-0 items-center rounded-lg border border-[#ECE4DC] bg-white px-3 text-[13px] font-semibold text-[#502D55] transition-colors hover:bg-[#F8F4E9] '.$ring;
@endphp

<div data-full-code-section>
    <p id="{{ $id }}-label" class="mb-2 {{ $blockLabel }}">{{ __('admin.content.lessons.full_code') }}</p>

    <div class="overflow-hidden rounded-lg bg-[#2A1630] text-left" dir="ltr" @if ($lesson['key'] !== '__LESSON__') data-locked-code="" @endif data-full-code>
        <div class="flex min-h-[40px] flex-wrap items-center gap-x-3 gap-y-1.5 border-b border-white/10 px-4 py-1.5">
            <span class="font-mono text-xs font-semibold text-[#F8F4E9]" data-full-file>{{ $lesson['file'] }}</span>
            <span class="ms-auto inline-flex items-center rounded px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wider data-[mode=auto]:bg-white/10 data-[mode=auto]:text-[#F6DBC0] data-[mode=manual]:bg-[#F6DBC0] data-[mode=manual]:text-[#502D55]"
                  data-code-chip data-mode="{{ $isManual ? 'manual' : 'auto' }}" data-auto="{{ __('admin.content.lessons.chip_auto') }}" data-manual="{{ __('admin.content.lessons.chip_manual') }}">{{ __('admin.content.lessons.chip_'.($isManual ? 'manual' : 'auto')) }}</span>
            <div role="group" aria-labelledby="{{ $id }}-label" class="inline-flex rounded-md border border-white/20 p-0.5" data-code-switch>
                <button type="button" data-code-mode="locked" aria-pressed="{{ $isManual ? 'false' : 'true' }}" class="{{ $modeButton }}">
                    <svg class="h-3 w-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                    {{ __('admin.content.lessons.mode_locked') }}
                </button>
                <button type="button" data-code-mode="unlocked" aria-pressed="{{ $isManual ? 'true' : 'false' }}" class="{{ $modeButton }}">
                    <svg class="h-3 w-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 9.9-1"/></svg>
                    {{ __('admin.content.lessons.mode_unlocked') }}
                </button>
            </div>
        </div>

        {{-- Auto: the steps' code, coloured; the lines of the step that changed light up for a moment --}}
        <div @class(['hidden' => $isManual]) data-full-auto>
            <pre dir="ltr" class="relative overflow-x-auto px-4 py-3 text-[13px] leading-6 text-[#F3ECE4]"><span class="pointer-events-none absolute inset-y-0 start-0 min-w-full" aria-hidden="true" data-full-marks></span><code class="code-font relative" data-highlight="{{ $lesson['language'] }}">{{ $lesson['code'] }}</code></pre>
        </div>

        {{-- Manual: the same code box as the steps' (a long line scrolls sideways inside it) --}}
        <div @class(['hidden' => ! $isManual]) data-full-manual>
            <textarea rows="4" spellcheck="false" autocapitalize="off" autocomplete="off" dir="ltr" wrap="off" data-full-editor data-auto-height aria-labelledby="{{ $id }}-label" aria-describedby="{{ $id }}-warning"
                      class="code-font code-input block w-full resize-none overflow-x-auto overflow-y-hidden !whitespace-pre !break-normal border-0 bg-[#2A1630] px-4 py-3 text-left text-[#F3ECE4]">{{ "\n".$manual }}</textarea>
        </div>
    </div>

    <input type="hidden" name="lesson_code[{{ $lesson['key'] }}]" value="{{ $manual }}" data-code-input data-saved="{{ $lesson['steps']['manual_saved'] }}">

    <div id="{{ $id }}-warning" @class(['mt-2 flex-wrap items-center gap-x-3 gap-y-2 rounded-lg bg-[#F6DBC0]/50 px-3 py-2 text-sm text-[#502D55]', 'flex' => $isManual, 'hidden' => ! $isManual]) data-manual-warning>
        <svg class="h-4 w-4 shrink-0 text-[#935073]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
        <p class="min-w-[12rem] flex-1">{{ __('admin.content.lessons.manual_warning') }}</p>
        <button type="button" data-resync class="{{ $smallButton }}">{{ __('admin.content.lessons.resync') }}</button>
    </div>

    {{-- Before the manual code is replaced by the steps' code (Re-sync, or locking again) --}}
    <div class="mt-2 hidden flex-wrap items-center justify-between gap-3 rounded-lg bg-[#FEE2E2]/50 px-3 py-2" role="group" aria-labelledby="{{ $id }}-confirm" data-code-confirm>
        <p id="{{ $id }}-confirm" class="text-sm text-[#2B1730]">{{ __('admin.content.lessons.replace_confirm') }}</p>
        <div class="flex gap-2">
            <button type="button" data-cancel-replace class="{{ $smallButton }}">{{ __('admin.cancel') }}</button>
            <button type="button" data-confirm-replace class="inline-flex h-8 items-center rounded-lg bg-[#B91C1C] px-3 text-[13px] font-semibold text-white transition-colors hover:bg-[#991B1B] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#B91C1C]">{{ __('admin.content.lessons.replace') }}</button>
        </div>
    </div>

    <p class="mt-2 text-xs text-[#6E5B70]">{{ __('admin.content.lessons.code_note') }}</p>
</div>
