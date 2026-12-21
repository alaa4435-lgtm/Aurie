@extends('layouts.admin')

@section('title', $stage->localizedTitle().' | '.__('admin.content.title'))

@php
    $guide = $stage->guide;
    $locales = ['en' => __('admin.content.english'), 'ar' => __('admin.content.arabic')];
    $savedLines = fn (string $field): string => implode("\n", $guide?->{$field} ?? []);
    $resourceCount = collect($resourceRows)->where('deleted', false)->count();
    $focusRing = 'focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#935073]';
    $panel = 'rounded-xl border border-[#ECE4DC] bg-white p-5 sm:p-6';
@endphp

@section('content')
    {{-- The language and the section are two data attributes on the form: every field stays in it, only hidden --}}
    <style>
        [data-stage-editor][data-lang="en"] [data-locale="ar"],
        [data-stage-editor][data-lang="ar"] [data-locale="en"],
        [data-stage-editor][data-section="objective"] [data-panel]:not([data-panel="objective"]),
        [data-stage-editor][data-section="requirements"] [data-panel]:not([data-panel="requirements"]),
        [data-stage-editor][data-section="lessons"] [data-panel]:not([data-panel="lessons"]),
        [data-stage-editor][data-section="checks"] [data-panel]:not([data-panel="checks"]),
        [data-stage-editor][data-section="resources"] [data-panel]:not([data-panel="resources"]) { display: none; }
        /* A focused field never hides behind the site header and the save bar */
        html { scroll-padding-top: 11rem; }
    </style>

    <a href="{{ route('admin.content.index') }}" class="inline-flex min-h-[44px] items-center gap-1.5 text-sm font-semibold text-[#502D55] transition-colors hover:text-[#935073] focus-visible:rounded {{ $focusRing }}">
        <svg class="h-4 w-4 rtl:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 18 9 12 15 6"/></svg>
        {{ __('admin.content.back') }}
    </a>

    <form method="POST" action="{{ route('admin.content.guide.update', $stage) }}" autocomplete="off" novalidate
          data-stage-editor="{{ $stage->id }}" data-lang="{{ app()->getLocale() === 'ar' ? 'ar' : 'en' }}" data-section="objective"
          data-saved-order="{{ json_encode($stage->resources->modelKeys()) }}" data-unsaved-forms="{{ json_encode(__('admin.content.unsaved')) }}"
          data-moved-text="{{ __('admin.content.moved') }}" data-move-label="{{ __('admin.content.move') }}"
          data-delete-label="{{ __('admin.content.delete_resource') }}" data-untitled="{{ __('admin.content.untitled') }}">
        @csrf
        @method('PUT')

        {{-- Save bar, under the site header --}}
        <div class="sticky top-16 z-30 -mx-4 flex items-center justify-between gap-4 border-b border-[#ECE4DC] bg-[#FAFAFA] px-4 py-3 sm:-mx-6 sm:px-6 lg:mx-0 lg:px-0" data-save-bar>
            <div class="min-w-0">
                <h1 class="font-serif text-2xl leading-tight text-[#2B1730] sm:text-3xl">{{ $stage->localizedTitle() }}</h1>
                <p class="mt-0.5 text-sm text-[#6E5B70]">{{ $stage->template ? __('catalog.templates.'.$stage->template->slug.'.name') : __('admin.content.stage_zero') }}</p>
            </div>
            <div class="flex shrink-0 flex-col-reverse items-end gap-1 sm:flex-row sm:items-center sm:gap-4">
                <p class="text-xs font-medium text-[#935073] sm:text-sm" role="status" data-unsaved></p>
                <button type="submit" class="inline-flex min-h-[44px] items-center gap-2 rounded-lg bg-[#502D55] px-5 text-sm font-semibold text-white transition-colors hover:bg-[#3F2244] focus-visible:outline-offset-2 {{ $focusRing }}">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                    {{ __('admin.save_all') }}
                </button>
            </div>
        </div>

        {{-- Language switch --}}
        <div role="radiogroup" aria-label="{{ __('admin.content.language') }}" class="mt-6 inline-flex rounded-lg border border-[#ECE4DC] bg-white p-1" data-language-switch>
            @foreach (['en' => 'English', 'ar' => 'العربية'] as $locale => $language)
                <button type="button" role="radio" aria-checked="false" data-set-lang="{{ $locale }}"
                        class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-md px-5 text-sm font-semibold text-[#6E5B70] transition-colors hover:text-[#502D55] aria-checked:bg-[#502D55] aria-checked:text-white {{ $focusRing }}">
                    <span lang="{{ $locale }}">{{ $language }}</span>
                    <span class="hidden h-2.5 w-2.5 rounded-full border border-white bg-[#935073]" title="{{ __('admin.content.has_empty') }}" data-empty-dot="{{ $locale }}"><span class="sr-only">({{ __('admin.content.has_empty') }})</span></span>
                </button>
            @endforeach
        </div>

        {{-- Section tabs --}}
        <div class="mb-5 mt-4 overflow-x-auto border-b border-[#ECE4DC]">
            <div role="tablist" aria-label="{{ __('admin.content.sections') }}" class="flex gap-6" data-section-tabs>
                @foreach (__('admin.content.tabs') as $section => $label)
                    @continue($section === 'lessons' && $lessons === [])
                    <button type="button" role="tab" id="tab-{{ $section }}" aria-controls="panel-{{ $section }}" aria-selected="false" data-set-section="{{ $section }}"
                            class="inline-flex min-h-[44px] shrink-0 items-center gap-2 whitespace-nowrap border-b-2 border-transparent text-sm font-semibold text-[#6E5B70] transition-colors hover:text-[#502D55] focus-visible:-outline-offset-2 aria-selected:border-[#502D55] aria-selected:text-[#502D55] {{ $focusRing }}">
                        {{ $label }}
                        @if ($section === 'resources')
                            <span class="rounded-md bg-[#F6DBC0] px-1.5 py-1 text-[11px] font-bold leading-none text-[#502D55]" data-resource-count>{{ $resourceCount }}</span>
                        @elseif ($section === 'lessons')
                            <span class="rounded-md bg-[#ECE4DC] px-1.5 py-1 text-[11px] font-bold leading-none text-[#502D55]">{{ count($lessons) }}</span>
                        @endif
                    </button>
                @endforeach
            </div>
        </div>

        {{-- Objective and concepts, requirements --}}
        @foreach (['objective' => ['objective', 'concepts'], 'requirements' => ['requirements']] as $section => $fields)
            <div role="tabpanel" id="panel-{{ $section }}" aria-labelledby="tab-{{ $section }}" data-panel="{{ $section }}" class="{{ $panel }} flex flex-col gap-6">
                @unless ($guide)
                    <p class="text-sm text-[#6E5B70]">{{ __('admin.content.no_guide') }}</p>
                @endunless

                @foreach ($fields as $name)
                    @foreach ($locales as $locale => $language)
                        @php
                            $field = $name.'_'.$locale;
                            $isList = $name !== 'objective';
                            $saved = $isList ? $savedLines($field) : (string) $guide?->{$field};
                            $error = $errors->first($field) ?: $errors->first($field.'.*');
                            $describedBy = trim(($isList ? $field.'-help ' : '').($error ? $field.'-error' : ''));
                        @endphp
                        <div data-locale="{{ $locale }}">
                            <x-admin.field :for="$field" :label="__('admin.labels.'.$name)" :help="$isList ? __('admin.content.one_per_line') : null" :error="$error">
                                <x-admin.textarea :id="$field" :name="$field" :lang="$locale" :dir="$locale === 'ar' ? 'rtl' : 'ltr'" rows="3" required
                                                  class="resize-none overflow-hidden" data-auto-height :data-saved="$saved"
                                                  :aria-describedby="$describedBy ?: null" :invalid="(bool) $error">{{ old($field, $saved) }}</x-admin.textarea>
                            </x-admin.field>
                        </div>
                    @endforeach
                @endforeach

                @if ($section === 'objective')
                    <x-admin.field for="estimated_minutes" :label="__('admin.labels.estimated_minutes')" :error="$errors->first('estimated_minutes')" class="max-w-[12rem]">
                        <x-admin.input id="estimated_minutes" name="estimated_minutes" type="number" min="1" max="240" required
                                       :data-saved="$guide?->estimated_minutes ?? 15" :value="old('estimated_minutes', $guide?->estimated_minutes ?? 15)" :invalid="$errors->has('estimated_minutes')" />
                    </x-admin.field>
                @endif
            </div>
        @endforeach

        {{-- Lesson texts (the structure and the code stay in the seeder) --}}
        @if ($lessons !== [])
            <div role="tabpanel" id="panel-lessons" aria-labelledby="tab-lessons" data-panel="lessons" class="overflow-hidden rounded-xl border border-[#ECE4DC] bg-white">
                @include('admin.content.partials.lessons')
            </div>
        @endif

        {{-- Checks: nothing is editable here --}}
        <div role="tabpanel" id="panel-checks" aria-labelledby="tab-checks" data-panel="checks" class="{{ $panel }}">
            <p class="text-sm text-[#6E5B70]">{{ __('admin.content.checks_note') }}</p>
        </div>

        {{-- Resources --}}
        <div role="tabpanel" id="panel-resources" aria-labelledby="tab-resources" data-panel="resources" class="overflow-hidden rounded-xl border border-[#ECE4DC] bg-white">
            @error('resources')
                <p class="px-5 pt-4 text-xs font-medium text-[#B91C1C]" data-row-error>{{ $message }}</p>
            @enderror
            <p @class(['px-5 py-5 text-sm text-[#6E5B70]', 'hidden' => $resourceRows !== []]) data-no-resources>{{ __('admin.content.no_resources') }}</p>

            <ul class="divide-y divide-[#ECE4DC]" data-resource-list>
                @foreach ($resourceRows as $row)
                    @include('admin.content.partials.resource-row', $row)
                @endforeach
            </ul>

            <button type="button" data-add-resource
                    class="flex min-h-[52px] w-full items-center gap-2 border-t border-[#ECE4DC] px-5 text-start text-sm font-semibold text-[#502D55] transition-colors hover:bg-[#F8F4E9] focus-visible:-outline-offset-2 {{ $focusRing }}">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                {{ __('admin.content.add_resource') }}
            </button>
        </div>

        <p class="sr-only" aria-live="polite" data-announce></p>
    </form>

    <template id="resource-row-template">
        @include('admin.content.partials.resource-row', ['key' => '__KEY__', 'saved' => null, 'values' => [], 'deleted' => false])
    </template>
@endsection

@push('scripts')
    <script src="{{ asset('js/admin/stage-editor.js') }}?v={{ filemtime(public_path('js/admin/stage-editor.js')) }}"></script>
@endpush
