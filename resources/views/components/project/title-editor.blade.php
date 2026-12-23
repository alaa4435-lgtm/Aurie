{{--
    Project name with a pencil button next to it. Clicking the pencil swaps the name for a small form
    (text field + Save + Cancel); Enter saves, Esc cancels. Saves with PATCH projects.update and returns to the same page.
    Errors use the `renameProject` bag and reopen only this project's editor (hidden project_id).
    The pencil and the form are `relative z-10`, so they stay clickable inside a card that is one big link.
    Usage: <x-project.title-editor :project="$project" as="h2" text-class="font-serif text-xl text-ink" />
    Plain JS (the learner layout has no Alpine); without JS the name shows without the pencil.
    Visibility uses the `hidden` CLASS, never the hidden attribute: Tailwind's `flex` would override the attribute.
    While renaming, elements marked data-hide-while-renaming inside the same [data-project-card] (the status badge,
    the line under the name) are hidden, so the field, Save and Cancel stay on one line.
--}}
@props([
    'project',
    'as' => 'h2',
    'textClass' => 'font-serif text-xl text-ink',
])

@php
    $bag = $errors->getBag('renameProject');
    $isOpen = $bag->any() && (int) old('project_id') === $project->id;
    $fieldId = 'project-title-'.$project->id;
@endphp

<div {{ $attributes->merge(['class' => 'min-w-0']) }} data-title-editor data-original="{{ $project->title }}">
    <div @class(['min-w-0 items-center gap-1', 'hidden' => $isOpen, 'flex' => ! $isOpen]) data-title-view>
        <{{ $as }} class="truncate {{ $textClass }}" data-title-text>{{ $project->title }}</{{ $as }}>
        <button type="button" data-title-edit
            aria-label="{{ __('project.rename') }}: {{ $project->title }}" title="{{ __('project.rename') }}"
            class="relative z-10 hidden h-8 w-8 shrink-0 items-center justify-center rounded-lg text-[#6E5B70] transition-colors hover:bg-[#F8F4E9] hover:text-[#502D55] focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#935073]">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>
        </button>
    </div>

    <form method="POST" action="{{ route('projects.update', $project) }}"
        @class(['relative z-10 min-w-0 flex-wrap items-center gap-1.5', 'flex' => $isOpen, 'hidden' => ! $isOpen]) data-title-form>
        @csrf
        @method('PATCH')
        <input type="hidden" name="project_id" value="{{ $project->id }}">

        <label for="{{ $fieldId }}" class="sr-only">{{ __('project.name_label') }}</label>
        <input id="{{ $fieldId }}" type="text" name="title" required maxlength="255" autocomplete="off" data-title-input
            value="{{ $isOpen ? old('title') : $project->title }}"
            @if ($isOpen) aria-invalid="true" aria-describedby="{{ $fieldId }}-error" autofocus @endif
            class="w-0 min-w-0 flex-1 rounded-lg border border-[#9C8A9E] bg-white px-3 py-1.5 text-[15px] text-[#2B1730] focus:border-[#935073] focus:outline-none focus:ring-2 focus:ring-[#935073]/30">

        <button type="submit" title="{{ __('project.rename_save') }}" data-title-save data-save-shortcut="focus"
            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#502D55] text-[#F8F4E9] hover:bg-[#3D2143] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#935073]">
            <span class="sr-only">{{ __('project.rename_save') }}</span>
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
        </button>
        <button type="button" title="{{ __('project.rename_cancel') }}" data-title-cancel
            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-[#6E5B70] hover:bg-[#F8F4E9] hover:text-[#502D55] focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#935073]">
            <span class="sr-only">{{ __('project.rename_cancel') }}</span>
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
        </button>

        @if ($isOpen)
            <p id="{{ $fieldId }}-error" class="w-full text-sm text-[#B91C1C]" role="alert">{{ $bag->first('title') }}</p>
        @endif
    </form>
</div>

@once
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('[data-title-editor]').forEach((editor) => {
                const view = editor.querySelector('[data-title-view]');
                const form = editor.querySelector('[data-title-form]');
                const input = editor.querySelector('[data-title-input]');
                const pencil = editor.querySelector('[data-title-edit]');

                // Show/hide with the `hidden` class: the HTML hidden attribute loses to Tailwind's `flex`
                const show = (element, visible) => {
                    element.classList.toggle('hidden', ! visible);
                    element.classList.toggle('flex', visible);
                };

                show(pencil, true); // the pencil only shows when this script runs

                // The badge and the line under the name step aside while the form is open
                const aside = [...(editor.closest('[data-project-card]')?.querySelectorAll('[data-hide-while-renaming]') ?? [])];
                const renaming = (on) => aside.forEach((element) => element.classList.toggle('hidden', on));

                if (! form.classList.contains('hidden')) {
                    renaming(true); // reopened after a validation error
                }

                const open = () => {
                    renaming(true);
                    show(view, false);
                    show(form, true);
                    input.focus();
                    input.select();
                };

                const close = () => {
                    input.value = editor.dataset.original;
                    form.querySelector('[role="alert"]')?.remove();
                    input.removeAttribute('aria-invalid');
                    show(form, false);
                    show(view, true);
                    renaming(false);
                    pencil.focus();
                };

                pencil.addEventListener('click', open);
                editor.querySelector('[data-title-cancel]').addEventListener('click', close);

                input.addEventListener('keydown', (event) => {
                    if (event.key === 'Escape') {
                        event.preventDefault();
                        close();
                    }
                });

                // Nothing changed: just close, no request
                form.addEventListener('submit', (event) => {
                    if (input.value.trim() === editor.dataset.original.trim()) {
                        event.preventDefault();
                        close();
                    }
                });
            });
        });
    </script>
@endonce
