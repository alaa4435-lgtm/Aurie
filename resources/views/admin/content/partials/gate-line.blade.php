{{-- One line of the checklist: its text in both languages, move and delete. $index "__LINE__": the template of a new line. --}}
<li class="flex items-start gap-1" data-checklist-line>
    <div class="min-w-0 flex-1">
        @foreach ($locales as $locale => $language)
            @php($error = is_int($index) ? $errors->first("gate_checklist.{$index}.{$locale}") : '')
            <div data-locale="{{ $locale }}">
                <x-admin.textarea :id="'gate-line-'.$index.'-'.$locale" :name="'gate_checklist['.$index.']['.$locale.']'" :lang="$locale" :dir="$locale === 'ar' ? 'rtl' : 'ltr'" rows="1" required :maxlength="\App\Support\GuideGateTexts::MAX_LINE_LENGTH"
                                  class="block resize-none overflow-hidden" data-auto-height aria-labelledby="gate-checklist-label"
                                  :placeholder="__('admin.content.lessons.write_'.($locale === 'ar' ? 'arabic' : 'english'))"
                                  :aria-describedby="$error ? 'gate-line-'.$index.'-'.$locale.'-error' : null" :invalid="(bool) $error">{{ $line[$locale] ?? '' }}</x-admin.textarea>
                @if ($error)
                    <p id="gate-line-{{ $index }}-{{ $locale }}-error" class="mt-1.5 text-xs font-medium text-[#B91C1C]">{{ $error }}</p>
                @endif
            </div>
        @endforeach
    </div>
    <div class="flex shrink-0 items-center pt-1.5">
        @foreach (['-1' => ['move_up', '18 15 12 9 6 15'], '1' => ['move_down', '6 9 12 15 18 9']] as $direction => [$label, $points])
            <button type="button" data-move-line="{{ $direction }}" title="{{ __('admin.content.'.$label) }}" class="{{ $iconButton }} hover:bg-[#F8F4E9] hover:text-[#502D55]">
                <span class="sr-only">{{ __('admin.content.'.$label) }}</span>
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="{{ $points }}"/></svg>
            </button>
        @endforeach
        <button type="button" data-remove-line title="{{ __('admin.delete') }}" class="{{ $iconButton }} hover:bg-[#FEE2E2] hover:text-[#B91C1C]">
            <span class="sr-only">{{ __('admin.delete') }}</span>
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>
        </button>
    </div>
</li>
