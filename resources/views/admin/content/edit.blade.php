@extends('layouts.admin')

@section('title', $stage->localizedTitle().' | '.__('admin.content.title'))

@php
    $guide = $stage->guide;
    $locales = ['en' => __('admin.content.english'), 'ar' => __('admin.content.arabic')];
    $savedLines = fn (string $field): string => implode("\n", $guide?->{$field} ?? []);
    $resourceCount = collect($resourceRows)->where('deleted', false)->count();
    // Keyboard focus only: a 2px plum ring with rounded corners, 2px away from the control
    $focusRing = 'focus:outline-none focus-visible:rounded-md focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#502D55]';
    // The tabs' counts (Lessons, Resources): one look, a little darker on the open tab
    $countBadge = 'rounded bg-[#EFE7F1] px-1.5 py-0.5 text-[11px] font-semibold leading-none text-[#502D55] transition-colors group-aria-selected:bg-[#DECFE2]';
    $panel = 'rounded-xl border border-[#ECE4DC] bg-white p-5';
    $project = $stage->template ? __('catalog.templates.'.$stage->template->slug.'.name') : __('admin.content.every_project');
    // Guides sit at the odd places of a template's roadmap (1, 3, 5…); Stage 0 is the shared introduction
    $stageNumber = $stage->template ? intdiv($stage->order + 1, 2) : 0;
@endphp

@section('content')
    {{-- The language and the section are two data attributes on the form: every field stays in it, only hidden --}}
    <style>
        [data-stage-editor][data-lang="en"] [data-locale="ar"],
        [data-stage-editor][data-lang="ar"] [data-locale="en"],
        [data-stage-editor][data-section="objective"] [data-panel]:not([data-panel="objective"]),
        [data-stage-editor][data-section="requirements"] [data-panel]:not([data-panel="requirements"]),
        [data-stage-editor][data-section="lessons"] [data-panel]:not([data-panel="lessons"]),
        [data-stage-editor][data-section="workspace"] [data-panel]:not([data-panel="workspace"]),
        [data-stage-editor][data-section="resources"] [data-panel]:not([data-panel="resources"]) { display: none; }
        /* A focused field never hides behind the site header and the editor header */
        html { scroll-padding-top: 13rem; }
        /* No browser focus box after a click; keyboard focus keeps its ring */
        [data-stage-editor] :focus:not(:focus-visible) { outline: none; }
        [data-stage-editor] :is(input, textarea, select):focus-visible { outline: 2px solid #502D55; outline-offset: 2px; box-shadow: none; }
        [data-stage-editor] :is([data-step-code], [data-starter-editor]):focus-visible { outline: 2px solid #F6DBC0; outline-offset: -2px; }
    </style>

    <form method="POST" action="{{ route('admin.content.guide.update', $stage) }}" autocomplete="off" novalidate
          data-stage-editor="{{ $stage->id }}" data-lang="{{ app()->getLocale() === 'ar' ? 'ar' : 'en' }}" data-section="objective"
          data-saved-order="{{ json_encode($stage->resources->modelKeys()) }}" data-unsaved-forms="{{ json_encode(__('admin.content.unsaved')) }}"
          data-moved-text="{{ __('admin.content.moved') }}" data-move-label="{{ __('admin.content.move') }}"
          data-delete-label="{{ __('admin.content.delete_resource') }}" data-untitled="{{ __('admin.content.untitled') }}"
          data-step-label="{{ __('admin.content.lessons.types.step') }}" data-place-start="{{ __('admin.content.lessons.place_start') }}" data-place-after="{{ __('admin.content.lessons.place_after') }}" data-note-label="{{ __('admin.content.lessons.note_label') }}" data-full-code-updated="{{ __('admin.content.lessons.full_code_updated') }}" data-check-url="{{ route('admin.content.guide.check', $stage) }}">
        @csrf
        @method('PUT')
        {{-- What this page was opened with: another admin's save in between is noticed (StageEditorVersion) --}}
        <input type="hidden" name="loaded_version" value="{{ old('loaded_version', $version) }}">

        {{-- Editor header, sticky under the site header: where you are, save, sections, language --}}
        <div class="sticky top-16 z-30 -mx-4 border-b border-transparent bg-[#FAFAFA] px-4 pt-3 transition-[background-color,box-shadow,border-color] duration-200 data-[stuck=true]:border-[#ECE4DC] data-[stuck=true]:bg-white data-[stuck=true]:shadow-[0_8px_16px_-12px_rgba(43,23,48,0.25)] sm:-mx-6 sm:px-6 lg:-mx-4 lg:px-4" data-save-bar data-stuck="false">
            {{-- Row 1: breadcrumb --}}
            <nav aria-label="{{ __('admin.content.breadcrumb') }}">
                <ol class="flex flex-wrap items-center gap-1.5 text-xs text-[#6E5B70]">
                    <li>
                        <a href="{{ route('admin.content.index') }}" class="font-semibold text-[#502D55] transition-colors hover:text-[#935073] {{ $focusRing }}">{{ __('admin.content.title') }}</a>
                    </li>
                    @foreach ([$project, $stage->localizedTitle()] as $crumb)
                        <li class="flex items-center gap-1.5">
                            <svg class="h-3 w-3 shrink-0 rtl:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg>
                            @if ($loop->last)
                                <span class="font-semibold text-[#2B1730]" aria-current="page">{{ $crumb }}</span>
                            @else
                                <span>{{ $crumb }}</span>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </nav>

            {{-- Row 2: title and save --}}
            <div class="mt-2 flex items-center justify-between gap-4">
                <div class="min-w-0">
                    <h1 class="break-words font-serif text-[22px] leading-7 text-[#2B1730]">{{ $stage->localizedTitle() }}</h1>
                    <p class="mt-0.5 text-xs text-[#6E5B70]">{{ $project }} · {{ __('admin.content.stage_number', ['number' => $stageNumber]) }}</p>
                </div>
                {{-- On a phone the count goes under "Save all": beside it, it covered a long stage name --}}
                <div class="flex shrink-0 flex-col-reverse items-end gap-1.5 sm:flex-row sm:items-center sm:gap-3" data-save-group>
                    <span role="status">
                        <span class="rounded-full bg-[#F6DBC0]/70 px-2.5 py-1 text-xs font-medium text-[#502D55] empty:hidden" data-unsaved></span>
                    </span>
                    <button type="submit" data-save-all aria-keyshortcuts="Control+S Meta+S" title="Ctrl+S" class="inline-flex h-8 items-center gap-1.5 rounded-lg bg-[#502D55] px-3 text-[13px] font-semibold text-white transition-colors hover:bg-[#3F2244] {{ $focusRing }}">
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                        {{ __('admin.save_all') }}
                    </button>
                </div>
            </div>

            {{-- Row 3: section tabs, language --}}
            <div class="mt-3 flex items-center justify-between gap-4 border-b border-[#ECE4DC]">
                <div class="-mb-px -ms-2 min-w-0 overflow-x-auto px-1 pt-1 [scrollbar-width:none] lg:overflow-visible">
                    <div role="tablist" aria-label="{{ __('admin.content.sections') }}" class="flex gap-[10px]" data-section-tabs>
                        @foreach (__('admin.content.tabs') as $section => $label)
                            @continue(($section === 'lessons' && $lessons === []) || ($section === 'workspace' && $workspace === []))
                            <button type="button" role="tab" id="tab-{{ $section }}" aria-controls="panel-{{ $section }}" aria-selected="false" data-set-section="{{ $section }}"
                                    class="group relative inline-flex h-10 shrink-0 items-center gap-1.5 whitespace-nowrap px-1 text-sm font-medium text-[#6E5B70] transition-colors hover:text-[#502D55] aria-selected:font-semibold aria-selected:text-[#502D55] after:absolute after:inset-x-0 after:bottom-0 after:h-0.5 after:content-[''] aria-selected:after:bg-[#502D55] {{ $focusRing }}">
                                {{ $label }}
                                @if ($section === 'resources')
                                    <span class="{{ $countBadge }}" data-resource-count>{{ $resourceCount }}</span>
                                @elseif ($section === 'lessons')
                                    <span class="{{ $countBadge }}" data-lesson-count>{{ count($lessonPlan['shown']['order']) }}</span>
                                @endif
                            </button>
                        @endforeach
                    </div>
                </div>

                <div role="radiogroup" aria-label="{{ __('admin.content.language') }}" class="mb-1.5 inline-flex h-[26px] shrink-0 items-stretch rounded-md border border-[#ECE4DC] bg-white p-0.5" data-language-switch>
                    @foreach (['en' => ['EN', 'English'], 'ar' => ['ع', 'العربية']] as $locale => [$short, $language])
                        <button type="button" role="radio" aria-checked="false" data-set-lang="{{ $locale }}" aria-label="{{ $language }}" title="{{ $language }}"
                                class="relative inline-flex h-full w-8 items-center justify-center rounded text-xs font-semibold leading-none text-[#6E5B70] transition-colors hover:text-[#502D55] aria-checked:bg-[#502D55] aria-checked:text-white {{ $focusRing }}">
                            {{-- The letter hangs below its line: 3px up puts it level with "EN" --}}
                            <span lang="{{ $locale }}" @class(["relative -top-[3px] font-['Tajawal']" => $locale === 'ar']) aria-hidden="true">{{ $short }}</span>
                            <span class="absolute -end-1 -top-1 hidden h-2.5 w-2.5 rounded-full border-2 border-white bg-[#935073]" title="{{ __('admin.content.has_empty') }}" data-empty-dot="{{ $locale }}"><span class="sr-only">({{ __('admin.content.has_empty') }})</span></span>
                        </button>
                    @endforeach
                </div>
            </div>
        </div>

        @if (session('stage_changed'))
            <div role="alert" class="mt-4 rounded-xl border border-[#935073] bg-[#F6DBC0]/40 p-5" data-stage-changed>
                <p class="text-sm font-semibold text-[#2B1730]">{{ __('admin.content.changed_title') }}</p>
                <p class="mt-1 text-sm leading-6 text-[#6E5B70]">{{ __('admin.content.changed_text') }}</p>
                <a href="{{ route('admin.content.edit', $stage) }}" target="_blank" class="mt-3 inline-flex min-h-[44px] items-center rounded-lg border border-[#ECE4DC] bg-white px-4 text-sm font-semibold text-[#502D55] transition-colors hover:bg-[#F8F4E9] {{ $focusRing }}">{{ __('admin.content.changed_open') }}<span class="sr-only"> ({{ __('admin.content.lessons.new_tab') }})</span></a>
            </div>
        @endif

        {{-- Objective and concepts, requirements --}}
        @foreach (['objective' => ['objective', 'concepts'], 'requirements' => ['requirements']] as $section => $fields)
            <div role="tabpanel" id="panel-{{ $section }}" aria-labelledby="tab-{{ $section }}" data-panel="{{ $section }}" class="{{ $panel }} mt-4 flex flex-col gap-5">
                @unless ($guide)
                    <p class="text-sm text-[#6E5B70]">{{ __('admin.content.no_guide') }}</p>
                @endunless

                @if ($section === 'objective')
                    @include('admin.content.partials.stage-name')
                @endif

                @if ($section === 'requirements' && $gate)
                    @include('admin.content.partials.gate-texts')
                @endif

                @foreach ($fields as $name)
                    @foreach ($locales as $locale => $language)
                        @php
                            $field = $name.'_'.$locale;
                            $isList = $name !== 'objective';
                            $saved = $isList ? $savedLines($field) : (string) $guide?->{$field};
                            $value = old($field, $saved);
                            // "Restore original" fills the box; the save keeps it like any other edit
                            $default = $originalGuide === null ? null : ($isList ? implode("\n", $originalGuide[$field]) : $originalGuide[$field]);
                            $isEdited = $default !== null && str_replace("\r\n", "\n", (string) $value) !== $default;
                            $error = $errors->first($field) ?: $errors->first($field.'.*');
                            $describedBy = trim(($isList ? $field.'-help ' : '').($error ? $field.'-error' : ''));
                        @endphp
                        <div data-locale="{{ $locale }}" data-text-block="{{ $name }}">
                            <x-admin.field :for="$field" :label="__('admin.labels.'.$name)" :help="$isList ? __('admin.content.one_per_line').' '.__('admin.content.not_shown') : null" :error="$error">
                                @if ($default !== null)
                                    <x-slot:actions>
                                        <button type="button" data-reset-text="{{ $field }}" @class(['text-xs font-semibold text-[#502D55] transition-colors hover:text-[#935073]', $focusRing, 'hidden' => ! $isEdited])>{{ __('admin.workspace.restore') }}<span class="sr-only">: {{ __('admin.labels.'.$name) }}</span></button>
                                        <x-admin.badge tone="peach" :class="$isEdited ? '' : 'hidden'" data-edited-badge="{{ $field }}">{{ __('admin.content.lessons.edited') }}</x-admin.badge>
                                    </x-slot:actions>
                                @endif
                                <x-admin.textarea :id="$field" :name="$field" :lang="$locale" :dir="$locale === 'ar' ? 'rtl' : 'ltr'" rows="3" required
                                                  class="resize-none overflow-hidden" data-auto-height :data-saved="$saved" :data-default="$default"
                                                  :aria-describedby="$describedBy ?: null" :invalid="(bool) $error">{{ $value }}</x-admin.textarea>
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

        {{-- Lessons: their texts, and the code and steps the admin gave them (the originals stay in the seeder) --}}
        @if ($lessons !== [])
            <div role="tabpanel" id="panel-lessons" aria-labelledby="tab-lessons" data-panel="lessons" class="mt-4 overflow-hidden rounded-xl border border-[#ECE4DC] bg-white">
                @include('admin.content.partials.lessons')
            </div>
        @endif

        {{-- Workspace: the texts and starter code of the build step that follows this guide --}}
        @if ($workspace !== [])
            <div role="tabpanel" id="panel-workspace" aria-labelledby="tab-workspace" data-panel="workspace" class="mt-4 overflow-hidden rounded-xl border border-[#ECE4DC] bg-white">
                @include('admin.content.partials.workspace')
            </div>
        @endif

        {{-- Resources --}}
        @php $isRestoringResources = $originalResources['is_restoring'] ?? false; @endphp
        <div role="tabpanel" id="panel-resources" aria-labelledby="tab-resources" data-panel="resources" class="mt-4 overflow-hidden rounded-xl border border-[#ECE4DC] bg-white" data-restore-box="resources">
            {{-- "Restore original": the list is switched off (a disabled fieldset is not sent), the server puts the original back --}}
            @if ($originalResources['is_edited'] ?? false)
                @php $quietButton = 'inline-flex h-8 shrink-0 items-center rounded-lg border border-[#ECE4DC] bg-white px-3 text-[13px] font-semibold text-[#502D55] transition-colors hover:bg-[#F8F4E9] '.$focusRing; @endphp
                <input type="hidden" name="restore_resources" value="1" data-saved="" data-restore-input @disabled(! $isRestoringResources)>
                <div @class(['m-5 items-center justify-between gap-3 rounded-lg border border-dashed border-[#B9A5BA] px-4 py-3 text-sm text-[#6E5B70]', 'flex' => $isRestoringResources, 'hidden' => ! $isRestoringResources]) data-restore-note>
                    <p>{{ __('admin.content.restore_resources_note') }}</p>
                    <button type="button" data-undo-section class="{{ $quietButton }}">{{ __('admin.content.undo') }}</button>
                </div>
            @endif
            <fieldset @class(['min-w-0 flex-col', 'flex' => ! $isRestoringResources, 'hidden' => $isRestoringResources]) data-restore-body data-original-count="{{ $originalResources['count'] ?? 0 }}" @disabled($isRestoringResources)>
            @if ($originalResources['is_edited'] ?? false)
                <div class="flex items-center gap-3 border-b border-[#ECE4DC] px-5 py-3">
                    <x-admin.badge tone="peach">{{ __('admin.content.lessons.edited') }}</x-admin.badge>
                    <button type="button" data-restore-section class="{{ $quietButton }}">{{ __('admin.workspace.restore') }}</button>
                </div>
            @endif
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
                    class="flex min-h-[48px] w-full items-center gap-2 border-t border-[#ECE4DC] px-5 text-start text-sm font-semibold text-[#502D55] transition-colors hover:bg-[#F8F4E9] focus:outline-none focus-visible:outline focus-visible:outline-2 focus-visible:-outline-offset-4 focus-visible:outline-[#502D55]">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                {{ __('admin.content.add_resource') }}
            </button>
            </fieldset>
        </div>

        <p class="sr-only" aria-live="polite" data-announce></p>
    </form>

    {{-- Before "Restore original" deletes the lessons the admin added (lesson-plan.js fills the list) --}}
    @if ($lessons !== [])
        <dialog id="restore-plan" aria-labelledby="restore-plan-title" data-restore-plan-dialog
                class="w-[calc(100%-2rem)] max-w-md rounded-2xl border border-[#ECE4DC] bg-white p-0 text-start shadow-xl backdrop:bg-[#2B1730]/50">
            <div class="p-6 sm:p-8">
                <h2 id="restore-plan-title" class="font-serif text-2xl text-[#2B1730]">{{ __('admin.workspace.restore') }}</h2>
                <ul class="mt-4 flex max-h-[40vh] flex-col gap-3 overflow-y-auto rounded-lg bg-[#F8F4E9] px-4 py-3" data-restore-plan-list></ul>
                <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    <button type="button" data-restore-plan-confirm class="min-h-[44px] rounded-lg bg-[#B91C1C] px-5 text-sm font-semibold text-white transition-colors hover:bg-[#991B1B] {{ $focusRing }}">{{ __('admin.workspace.restore') }}</button>
                    <button type="button" data-restore-plan-cancel autofocus class="min-h-[44px] rounded-lg border border-[#ECE4DC] bg-white px-5 text-sm font-semibold text-[#502D55] transition-colors hover:bg-[#F8F4E9] {{ $focusRing }}">{{ __('admin.cancel') }}</button>
                </div>
            </div>
        </dialog>
        <template id="restore-plan-item">
            <li>
                <p class="text-sm font-semibold text-[#2B1730]"><bdi></bdi></p>
                <p class="mt-0.5 text-xs leading-5 text-[#6E5B70]">{{ __('admin.content.lessons.deleted_note') }}</p>
            </li>
        </template>
    @endif

    {{-- Before a save that removes a name the workspace checks look for, or makes a to-do required (stage-editor.js fills it) --}}
    @if ($workspace !== [])
    <dialog id="mismatch" aria-labelledby="mismatch-title" aria-describedby="mismatch-text" data-mismatch-dialog
            class="w-[calc(100%-2rem)] max-w-md rounded-2xl border border-[#ECE4DC] bg-white p-0 text-start shadow-xl backdrop:bg-[#2B1730]/50">
        <div class="flex max-h-[calc(100dvh-4rem)] flex-col gap-6 overflow-y-auto p-6 sm:p-8">
            <section class="hidden" data-required-part>
                <h2 id="required-title" class="font-serif text-2xl text-[#2B1730]">{{ __('admin.workspace.added.required') }}</h2>
                <p class="mt-2 text-sm leading-6 text-[#6E5B70]">{{ __('admin.workspace.added.required_note') }}</p>
                <ul class="mt-4 flex flex-col gap-3 rounded-lg bg-[#F8F4E9] px-4 py-3" data-required-list></ul>
                <p class="mt-4 text-sm leading-6 text-[#2B1730]" data-required-learners></p>
                <label class="mt-3 flex min-h-[44px] cursor-pointer items-center gap-3 text-sm font-semibold text-[#2B1730]">
                    <input type="checkbox" data-required-confirm class="h-5 w-5 shrink-0 accent-[#502D55] focus:ring-2 focus:ring-[#935073] focus:ring-offset-2">
                    {{ __('admin.workspace.added.confirm') }}
                </label>
            </section>
            <section data-mismatch-part>
            <h2 id="mismatch-title" class="font-serif text-2xl text-[#2B1730]">{{ __('admin.content.mismatch.title') }}</h2>
            <p id="mismatch-text" class="mt-2 text-sm leading-6 text-[#6E5B70]">{{ __('admin.content.mismatch.text') }}</p>
            <dl class="mt-4 flex max-h-[40vh] flex-col gap-3 overflow-y-auto rounded-lg bg-[#F8F4E9] px-4 py-3" data-mismatch-list></dl>
            </section>
            <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <button type="button" data-mismatch-save class="min-h-[44px] rounded-lg border border-[#ECE4DC] bg-white px-5 text-sm font-semibold text-[#502D55] transition-colors hover:bg-[#F8F4E9] disabled:cursor-not-allowed disabled:opacity-60 {{ $focusRing }}">{{ __('admin.content.mismatch.save') }}</button>
                <button type="button" data-mismatch-back autofocus class="min-h-[44px] rounded-lg bg-[#502D55] px-5 text-sm font-semibold text-white transition-colors hover:bg-[#3F2244] {{ $focusRing }}">{{ __('admin.content.mismatch.back') }}</button>
            </div>
        </div>
    </dialog>
    <template id="mismatch-place">
        <div>
            <dt class="text-xs font-semibold text-[#502D55]"></dt>
            <dd class="mt-1.5 flex flex-wrap gap-1.5"></dd>
        </div>
    </template>
    <template id="required-todo">
        <li class="text-sm leading-6 text-[#2B1730]"><p dir="auto" class="break-words"></p><p class="mt-0.5 break-words text-[#935073]"></p></li>
    </template>
    {{-- "Restore original" of a file with to-dos the admin added (added-todos.js) --}}
    <dialog id="restore-todos" aria-labelledby="restore-todos-title" aria-describedby="restore-todos-text" data-restore-todos-dialog
            class="w-[calc(100%-2rem)] max-w-md rounded-2xl border border-[#ECE4DC] bg-white p-0 text-start shadow-xl backdrop:bg-[#2B1730]/50">
        <div class="p-6 sm:p-8">
            <h2 id="restore-todos-title" class="font-serif text-2xl text-[#2B1730]">{{ __('admin.workspace.restore') }}</h2>
            <p id="restore-todos-text" class="mt-2 text-sm leading-6 text-[#6E5B70]">{{ __('admin.workspace.added.deleted_too') }}</p>
            <ul class="mt-4 flex max-h-[40vh] flex-col gap-3 overflow-y-auto rounded-lg bg-[#F8F4E9] px-4 py-3 text-sm font-semibold text-[#2B1730]" data-restore-todos-list></ul>
            <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <button type="button" data-restore-todos-confirm class="min-h-[44px] rounded-lg bg-[#B91C1C] px-5 text-sm font-semibold text-white transition-colors hover:bg-[#991B1B] {{ $focusRing }}">{{ __('admin.workspace.restore') }}</button>
                <button type="button" data-restore-todos-cancel autofocus class="min-h-[44px] rounded-lg border border-[#ECE4DC] bg-white px-5 text-sm font-semibold text-[#502D55] transition-colors hover:bg-[#F8F4E9] {{ $focusRing }}">{{ __('admin.cancel') }}</button>
            </div>
        </div>
    </dialog>
    @foreach ($workspace as $section)
        @if ($section['added'] !== null)
            <template id="added-todo-template-{{ $section['file'] }}">
                @include('admin.content.partials.added-todo', ['file' => $section['file'], 'index' => '__TODO__', 'todo' => [], 'types' => $section['added']['types'], 'firstNumber' => 0, 'ring' => $focusRing])
            </template>
        @endif
    @endforeach
    <template id="mismatch-name"><bdi dir="ltr" class="rounded border border-[#ECE4DC] bg-white px-1.5 font-mono text-xs leading-6 text-[#502D55]"></bdi></template>
    @endif

    @if ($lessons !== [])
        @php
            $emptyTexts = array_fill_keys(\App\Support\GuideLessonTexts::LOCALES, ['default' => '', 'saved' => '', 'value' => '', 'is_edited' => false]);
        @endphp
        @foreach (['step' => false, 'note' => true] as $kind => $isNoteTemplate)
            <template id="lesson-{{ $kind }}-template">
                @include('admin.content.partials.lesson-block', [
                    'lesson' => ['key' => '__LESSON__', 'file' => '', 'language' => ''],
                    'block' => ['block' => '__KEY__', 'field' => 'text', 'type' => 'step', 'number' => 0, 'code' => '',
                        'is_note' => $isNoteTemplate, 'texts' => $emptyTexts, 'titles' => $isNoteTemplate ? $emptyTexts : []],
                ])
            </template>
        @endforeach
        {{-- A new lesson: every text empty, no step yet (lesson-plan.js adds the first one) --}}
        @php
            $emptyLocales = array_fill_keys(\App\Support\GuideLessonTexts::LOCALES, '');
            $noSteps = \App\Support\GuideLessonSteps::encode(['steps' => [], 'lines' => []]);
            $newLesson = [
                'key' => '__LESSON__', 'is_added' => true, 'is_new' => true, 'is_optional' => false, 'is_removed' => false, 'is_hidden' => false,
                'saved_number' => null, 'original_index' => null, 'has_try' => false, 'goal' => [], 'file' => 'index.html', 'language' => 'html', 'code' => '',
                'has_steps' => true, 'titles' => $emptyLocales, 'states' => array_fill_keys(\App\Support\GuideLessonTexts::LOCALES, 'missing'), 'is_manual' => false,
                'steps' => ['value' => $noSteps, 'shown' => $noSteps, 'saved' => $noSteps, 'original' => '', 'is_saved' => false, 'manual' => '', 'manual_saved' => ''],
                'blocks' => array_map(fn (string $field): array => ['block' => 'lesson', 'field' => $field, 'type' => $field, 'number' => null, 'code' => '', 'texts' => $emptyTexts, 'titles' => []], ['title', 'intro', 'try', 'logic']),
                'preview' => ['default' => '', 'value' => '', 'is_saved' => false],
            ];
        @endphp
        <template id="lesson-tab-template">
            @include('admin.content.partials.lesson-tab', ['lesson' => $newLesson, 'number' => 0])
        </template>
        <template id="lesson-panel-template">
            @include('admin.content.partials.lesson-panel', ['lesson' => $newLesson, 'number' => 0, 'isOpen' => false])
        </template>
    @endif

    <template id="resource-row-template">
        @include('admin.content.partials.resource-row', ['key' => '__KEY__', 'saved' => null, 'values' => [], 'deleted' => false])
    </template>
@endsection

@push('scripts')
    {{-- The code boxes in the learner's font and colours --}}
    @vite('resources/fonts/mono.css')
    <link rel="stylesheet" href="{{ asset('css/code-theme.css') }}?v={{ filemtime(public_path('css/code-theme.css')) }}">
    <script type="module" src="{{ asset('js/guide/code-colors.js') }}"></script>
    <script src="{{ asset('js/admin/stage-editor.js') }}?v={{ filemtime(public_path('js/admin/stage-editor.js')) }}"></script>
    <script type="module" src="{{ asset('js/admin/lesson-steps.js') }}?v={{ filemtime(public_path('js/admin/lesson-steps.js')) }}"></script>
    <script type="module" src="{{ asset('js/admin/lesson-plan.js') }}?v={{ filemtime(public_path('js/admin/lesson-plan.js')) }}"></script>
    <script type="module" src="{{ asset('js/admin/gate-checklist.js') }}?v={{ filemtime(public_path('js/admin/gate-checklist.js')) }}"></script>
    <script type="module" src="{{ asset('js/admin/added-todos.js') }}?v={{ filemtime(public_path('js/admin/added-todos.js')) }}"></script>
@endpush
