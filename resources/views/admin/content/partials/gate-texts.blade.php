{{--
    The last screen of the guide, at the top of the "Requirements" tab: its title and the checklist, each in both languages.
    $gate: ContentManagementController::gateTexts(). public/js/admin/gate-checklist.js adds, moves and removes the lines;
    its hidden field has no name, it only counts the list as one unsaved change.
--}}
@php
    $iconButton = 'inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-md text-[#6E5B70] transition-colors disabled:pointer-events-none disabled:opacity-40 '.$focusRing;
    $restoreButton = 'text-xs font-semibold text-[#502D55] transition-colors hover:text-[#935073] '.$focusRing;
    $listError = $errors->first('gate_checklist');
    $isListEdited = $gate['shown']['checklist'] !== $gate['originals']['checklist'];
@endphp

@foreach ($locales as $locale => $language)
    @php
        $field = 'gate_title_'.$locale;
        $value = (string) $gate['shown']['title'][$locale];
        $default = $gate['originals']['title'][$locale];
        $error = $errors->first($field);
    @endphp
    <div data-locale="{{ $locale }}" data-text-block="gate_title">
        <x-admin.field :for="$field" :label="__('admin.content.gate.title')" :error="$error">
            <x-slot:actions>
                <button type="button" data-reset-text="{{ $field }}" @class([$restoreButton, 'hidden' => $value === $default])>{{ __('admin.workspace.restore') }}<span class="sr-only">: {{ __('admin.content.gate.title') }}</span></button>
                <x-admin.badge tone="peach" :class="$value === $default ? 'hidden' : ''" data-edited-badge="{{ $field }}">{{ __('admin.content.lessons.edited') }}</x-admin.badge>
            </x-slot:actions>
            <x-admin.textarea :id="$field" :name="$field" :lang="$locale" :dir="$locale === 'ar' ? 'rtl' : 'ltr'" rows="1" required :maxlength="\App\Support\GuideGateTexts::MAX_TITLE_LENGTH"
                              class="resize-none overflow-hidden" data-auto-height :data-saved="$gate['saved']['title'][$locale]" :data-default="$default"
                              :aria-describedby="$error ? $field.'-error' : null" :invalid="(bool) $error">{{ $value }}</x-admin.textarea>
        </x-admin.field>
    </div>
@endforeach

<div role="group" aria-labelledby="gate-checklist-label" class="border-b border-[#ECE4DC] pb-6" data-gate-checklist data-max-lines="{{ \App\Support\GuideGateTexts::MAX_LINES }}" data-original="{{ json_encode($gate['originals']['checklist'], JSON_UNESCAPED_UNICODE) }}">
    <input type="hidden" data-checklist-state data-saved="{{ json_encode($gate['saved']['checklist'], JSON_UNESCAPED_UNICODE) }}" value="{{ json_encode($gate['shown']['checklist'], JSON_UNESCAPED_UNICODE) }}">
    <div class="mb-1.5 flex min-h-[22px] flex-wrap items-center gap-x-3 gap-y-1">
        <p id="gate-checklist-label" class="text-sm font-medium text-[#2B1730]">{{ __('admin.content.gate.checklist') }}</p>
        <span class="ms-auto flex items-center gap-3">
            <button type="button" data-restore-checklist @class([$restoreButton, 'hidden' => ! $isListEdited])>{{ __('admin.workspace.restore') }}<span class="sr-only">: {{ __('admin.content.gate.checklist') }}</span></button>
            <x-admin.badge tone="peach" :class="$isListEdited ? '' : 'hidden'" data-checklist-badge>{{ __('admin.content.lessons.edited') }}</x-admin.badge>
        </span>
    </div>
    @if ($listError)
        <p class="mb-2 text-xs font-medium text-[#B91C1C]" data-row-error>{{ $listError }}</p>
    @endif

    <ol class="flex flex-col gap-2" data-checklist-lines>
        @foreach ($gate['shown']['checklist'] as $index => $line)
            @include('admin.content.partials.gate-line')
        @endforeach
    </ol>

    <button type="button" data-add-line class="mt-3 inline-flex h-8 items-center gap-1.5 rounded-lg border border-[#ECE4DC] bg-white px-3 text-[13px] font-semibold text-[#502D55] transition-colors hover:bg-[#F8F4E9] disabled:pointer-events-none disabled:opacity-40 {{ $focusRing }}">
        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        {{ __('admin.content.gate.add_line') }}
    </button>
</div>

<template id="gate-line-template">
    @include('admin.content.partials.gate-line', ['index' => '__LINE__', 'line' => ['en' => '', 'ar' => '']])
</template>
