{{--
    One lesson in the list of the "Lessons" tab: its button (number, title, dots), then move up, move down and remove.
    A hidden lesson has "Restore lesson" instead. public/js/admin/lesson-plan.js moves, numbers and marks the rows.
    $lesson: ContentManagementController::lessonRows(); with the key __LESSON__ it is the template of a new lesson.
    $number: its place among the lessons learners see (null: not one of them).
--}}
@php
    $ring = 'focus:outline-none focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#502D55]';
    $dot = 'h-2 w-2 shrink-0 rounded-full';
    $iconButton = 'inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-md text-[#6E5B70] transition-colors disabled:pointer-events-none disabled:opacity-40 '.$ring;
    $isInactive = $lesson['is_removed'];
@endphp

<li class="group/lesson relative w-60 shrink-0 rounded-lg lg:w-auto" data-lesson-item="{{ $lesson['key'] }}" @if ($lesson['is_added']) data-added @endif @if ($lesson['is_optional']) data-optional @endif
    @if ($lesson['is_hidden']) data-saved-hidden @endif @if ($isInactive) data-removed @endif data-original-index="{{ $lesson['original_index'] }}">
    <button type="button" @if ($lesson['key'] === '__LESSON__') data-show-lesson @else data-show-lesson="{{ $lesson['key'] }}" @endif aria-current="false" aria-controls="lesson-panel-{{ $lesson['key'] }}"
            class="flex min-h-[44px] w-full items-start gap-3 rounded-lg px-3 py-2.5 text-start text-sm text-[#6E5B70] transition-colors hover:bg-[#F8F4E9] hover:text-[#502D55] aria-[current=true]:bg-[#F8F4E9] aria-[current=true]:font-semibold aria-[current=true]:text-[#502D55] {{ $ring }}">
        <span class="mt-px inline-flex h-5 min-w-5 shrink-0 items-center justify-center rounded-md bg-[#ECE4DC] px-1 text-[11px] font-bold text-[#502D55] group-data-[removed]/lesson:invisible" aria-hidden="true" data-lesson-number-label>{{ $number }}</span>
        <span class="min-w-0 flex-1 break-words group-[&[data-removed]:not([data-saved-hidden])]/lesson:line-through">
            <span class="sr-only" data-lesson-name>{{ $number === null ? '' : __('admin.content.lessons.lesson', ['number' => $number]).': ' }}</span>
            @foreach ($lesson['titles'] as $locale => $title)
                <span data-locale="{{ $locale }}"><bdi dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}" data-lesson-title="{{ $lesson['key'] }}-{{ $locale }}">{{ $title !== '' ? $title : __('admin.content.untitled') }}</bdi></span>
            @endforeach
        </span>
        @if ($lesson['is_new'])
            <x-admin.badge tone="green">{{ __('admin.content.lessons.new') }}</x-admin.badge>
        @endif
        @foreach ($lesson['states'] as $locale => $state)
            <span class="mt-1.5 flex w-2 shrink-0" data-locale="{{ $locale }}">
                <span class="{{ $dot }} data-[state=none]:hidden data-[state=edited]:bg-[#166534] data-[state=missing]:bg-[#935073]" data-lesson-dot="{{ $lesson['key'] }}-{{ $locale }}" data-state="{{ $state }}"><span class="sr-only">{{ $state === 'none' ? '' : __('admin.content.lessons.legend.'.$state) }}</span></span>
            </span>
        @endforeach
        {{-- The full code is written by hand (Unlocked): a mauve ring, in both languages --}}
        <span @class(['mt-1.5 h-2 w-2 shrink-0 rounded-full border-2 border-[#935073]', 'hidden' => ! ($lesson['is_manual'] ?? false)]) title="{{ __('admin.content.lessons.legend.manual') }}" data-manual-dot="{{ $lesson['key'] }}"><span class="sr-only">{{ __('admin.content.lessons.legend.manual') }}</span></span>
    </button>

    {{-- The open lesson's buttons only: the list stays easy to read --}}
    <div class="hidden items-center gap-1 ps-10 pe-2 group-has-[[aria-current=true]]/lesson:flex group-data-[removed]/lesson:!hidden" data-lesson-actions>
        @foreach (['-1' => ['move_up', '18 15 12 9 6 15'], '1' => ['move_down', '6 9 12 15 18 9']] as $direction => [$label, $points])
            <button type="button" data-move-lesson="{{ $direction }}" title="{{ __('admin.content.lessons.'.$label) }}" class="{{ $iconButton }} hover:bg-[#F8F4E9] hover:text-[#502D55]">
                <span class="sr-only">{{ __('admin.content.lessons.'.$label) }}</span>
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="{{ $points }}"/></svg>
            </button>
        @endforeach
        <button type="button" data-remove-lesson title="{{ __('admin.content.lessons.remove_lesson') }}" class="{{ $iconButton }} hover:bg-[#FEE2E2] hover:text-[#B91C1C]">
            <span class="sr-only">{{ __('admin.content.lessons.remove_lesson') }}</span>
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>
        </button>
    </div>
</li>
