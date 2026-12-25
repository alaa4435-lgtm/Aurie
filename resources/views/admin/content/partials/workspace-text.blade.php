{{--
    One workspace text in both languages; the language switch shows one of them, and the Arabic box has the English text above it.
    $label, $texts: locale => [field (dotted input name), saved, value], $disabled: the section goes back to its original.
--}}
@foreach ($texts as $locale => $text)
    @php
        $isArabic = $locale === 'ar';
        $id = str_replace('.', '-', $text['field']);
        $referenceId = str_replace('.', '-', $texts['en']['field']);
        $error = $errors->first($text['field']) ?: null;
        $describedBy = trim(($isArabic ? $referenceId.'-reference ' : '').($error ? $id.'-error' : ''));
        $name = preg_replace('/\.([^.]+)/', '[$1]', $text['field']);
    @endphp
    <div data-locale="{{ $locale }}">
        <label for="{{ $id }}" class="mb-1.5 block text-sm font-medium text-[#2B1730]">{{ $label }}</label>
        @if ($isArabic)
            <div id="{{ $referenceId }}-reference" dir="ltr" lang="en" class="mb-2 flex items-start gap-2.5 rounded-lg border border-dashed border-[#B9A5BA] px-3 py-2 text-left text-sm leading-6 text-[#6E5B70]">
                <span class="mt-1 shrink-0 rounded bg-[#EFE7F1] px-1.5 py-0.5 text-[10px] font-semibold leading-none text-[#502D55]">EN</span>
                <p class="min-w-0 whitespace-pre-line break-words" data-workspace-reference="{{ $referenceId }}">{{ $texts['en']['value'] }}</p>
            </div>
        @endif
        <x-admin.textarea :id="$id" :name="$name" :lang="$locale" :dir="$isArabic ? 'rtl' : 'ltr'" rows="2" required maxlength="2000" class="block resize-none overflow-hidden"
                          data-auto-height :data-saved="$text['saved']" :disabled="$disabled" :aria-describedby="$describedBy ?: null" :invalid="(bool) $error">{{ $text['value'] }}</x-admin.textarea>
        @if ($error)
            <p id="{{ $id }}-error" class="mt-1.5 text-xs font-medium text-[#B91C1C]">{{ $error }}</p>
        @endif
    </div>
@endforeach
