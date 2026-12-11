{{--
    The "learn" screen of a lesson: its code with what the browser shows (included by lesson.blade.php).
    Lessons without steps open with it (title, one sentence, code, result, a note per line).
    Lessons with steps show it last, as "The full code": every step together, after the learner built it line by line.
--}}
<div class="lesson-part" data-part="learn" data-part-title="{{ $afterSteps ? __('stages.parts.full_code') : __('stages.parts.learn') }}">
    @if ($afterSteps)
        <p class="text-sm font-semibold text-[#935073]">{{ $eyebrow }}</p>
        <h3 tabindex="-1" data-slide-heading class="mt-2 {{ $heading }}">{{ __('stages.parts.full_code') }}</h3>
        <p class="mt-2 max-w-[60ch] text-lg leading-[1.75] text-[#4A3A4D]">{{ __('stages.full_code_lead') }}</p>
    @else
        <p class="text-sm font-semibold text-[#935073]">{{ $lessonOf }}</p>
        <h2 id="{{ $id }}-title" tabindex="-1" data-slide-heading class="lesson-title mt-2 font-serif text-[2rem] leading-[1.15] text-[#2B1730] focus:outline-none sm:text-[2.5rem]">{{ $title }}</h2>
        <p class="lesson-lead mt-3 max-w-[60ch] text-lg leading-[1.75] text-[#4A3A4D]">{{ \App\Support\GuideText::format($text('intro')) }}</p>
    @endif

    {{-- Code and result side by side (compare: before over after), what each line does in a card under both --}}
    <x-guide.panels class="mt-6">
        <x-slot:code>
            <x-guide.code-block :code="$lesson['code']" :language="$lesson['language']" class="min-h-0 flex-1" />
        </x-slot:code>
        @if ($hasPreview)
            <x-slot:result>
                @if ($isCompare)
                    <x-guide.browser :label="__('stages.before')" :srcdoc="$guide->lessonDocument($lesson, withStyle: false)" lazy fit
                        sandbox="allow-scripts" data-preview />
                    <x-guide.browser :label="__('stages.after')" :srcdoc="$document" lazy fit
                        sandbox="allow-scripts" data-preview data-result />
                @else
                    <x-guide.browser :label="__('stages.result')" :srcdoc="$document" lazy fit
                        sandbox="allow-scripts" data-preview data-result />
                @endif
            </x-slot:result>
        @endif
        @if ($explain !== [])
            <ul class="space-y-2" data-notes>
                @foreach ($explain as $row)
                    <li class="flex flex-wrap items-baseline gap-x-2 gap-y-1 text-[16px] leading-7 text-[#2B1730]" data-note>
                        <code dir="ltr" class="max-w-full break-all rounded-md bg-[#2A1630] px-2 py-0.5 text-left font-mono text-[13px] text-[#F6DBC0]">{{ $row['code'] }}</code>
                        <span>{{ \App\Support\GuideText::format($row['text']) }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-guide.panels>
</div>
