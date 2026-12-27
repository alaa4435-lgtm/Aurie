{{--
    The "Lessons" tab of the stage editor: the lesson list on the side, the chosen lesson's blocks in page order.
    Texts are sent as lesson_texts[lesson][block][field][locale], a lesson's code and steps as one JSON field,
    lesson_steps[lesson] (public/js/admin/lesson-steps.js). Which lessons there are, and their order, is one more JSON
    field, lesson_plan (public/js/admin/lesson-plan.js; App\Support\GuideLessonPlan).
    $lessons: ContentManagementController::lessonRows(). The script (public/js/admin/stage-editor.js) picks the lesson
    and keeps the dots, the "Edited" chips and the English reference in step with the boxes.
--}}
@php
    $ring = 'focus:outline-none focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#502D55]';
    $dot = 'h-2 w-2 shrink-0 rounded-full';
    $savedPlan = \App\Support\GuideLessonPlan::encode($lessonPlan['saved']);
    $shownPlan = \App\Support\GuideLessonPlan::encode($lessonPlan['shown']);
    $planError = $errors->first('lesson_plan');
    [$hiddenRows, $listRows] = collect($lessons)->partition(fn (array $lesson): bool => $lesson['is_hidden'] && $lesson['is_removed']);
    $places = array_flip($lessonPlan['shown']['order']);
    $numberOf = fn (array $lesson): ?int => isset($places[$lesson['key']]) ? $places[$lesson['key']] + 1 : null;
@endphp

<div data-lesson-plan data-max-lessons="{{ \App\Support\GuideLessonPlan::MAX_LESSONS }}" data-lesson-label="{{ __('admin.content.lessons.lesson') }}" data-original-order="{{ \App\Support\GuideLessonPlan::encode(['order' => \App\Support\GuideLessonPlan::state($guide->lessons, null)['order']]) }}"
     data-undo-label="{{ __('admin.content.undo') }}" data-hidden-note="{{ __('admin.content.lessons.hidden_note') }}">
    <input type="hidden" name="lesson_plan" value="{{ $shownPlan }}" data-plan-input data-saved="{{ $savedPlan }}">

    <div class="flex flex-wrap items-center gap-x-4 gap-y-2 border-b border-[#ECE4DC] px-5 py-4">
        <button type="button" data-add-lesson class="inline-flex min-h-[44px] items-center gap-2 rounded-lg bg-[#502D55] px-4 text-sm font-semibold text-white transition-colors hover:bg-[#3F2244] disabled:pointer-events-none disabled:opacity-40 {{ $ring }}">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            {{ __('admin.content.lessons.add_lesson') }}
        </button>
        <button type="button" data-restore-plan class="hidden text-xs font-semibold text-[#502D55] transition-colors hover:text-[#935073] focus-visible:rounded {{ $ring }}">{{ __('admin.workspace.restore') }}</button>
        @if ($planError)
            <p class="basis-full text-xs font-medium text-[#B91C1C]" data-row-error>{{ $planError }}</p>
        @endif
    </div>

    <div class="grid grid-cols-[minmax(0,1fr)] lg:grid-cols-[17rem_minmax(0,1fr)]">
        {{-- Lesson list --}}
        <nav aria-label="{{ __('admin.content.lessons.list') }}" class="border-b border-[#ECE4DC] p-3 lg:border-b-0 lg:border-e">
            <ol class="flex gap-1 overflow-x-auto lg:flex-col lg:overflow-visible" data-lesson-list>
                @foreach ($listRows as $lesson)
                    @include('admin.content.partials.lesson-tab', ['number' => $numberOf($lesson)])
                @endforeach
            </ol>

            <div @class(['mt-4 border-t border-[#ECE4DC] pt-3', 'hidden' => $hiddenRows->isEmpty()]) data-hidden-section>
                <p class="mb-1 px-3 text-xs font-semibold text-[#502D55]">{{ __('admin.content.lessons.hidden_lessons') }}</p>
                <ol class="flex gap-1 overflow-x-auto lg:flex-col lg:overflow-visible" data-hidden-list>
                    @foreach ($hiddenRows as $lesson)
                        @include('admin.content.partials.lesson-tab', ['number' => null])
                    @endforeach
                </ol>
            </div>

            <p class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1 px-3 text-xs text-[#6E5B70]" data-lesson-legend>
                @foreach (['edited' => 'bg-[#166534]', 'missing' => 'bg-[#935073]', 'manual' => 'border-2 border-[#935073]'] as $state => $colour)
                    <span class="inline-flex items-center gap-1.5"><span class="{{ $dot }} {{ $colour }}" aria-hidden="true"></span><span data-legend="{{ $state }}">{{ __('admin.content.lessons.legend.'.$state) }}</span></span>
                @endforeach
            </p>
        </nav>

        {{-- The chosen lesson --}}
        <div class="min-w-0" data-lesson-panels>
            @foreach ($lessons as $lesson)
                @include('admin.content.partials.lesson-panel', ['number' => $numberOf($lesson), 'isOpen' => $loop->first])
            @endforeach
        </div>
    </div>
</div>
