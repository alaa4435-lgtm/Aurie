{{--
    The admin's own to-dos of one file (App\Support\AddedTodos): under the original ones, and sent as one JSON field, so an
    empty list ("[]") is not the same as a list that was not sent. $section: ContentManagementController::workspaceSections().
    Script: public/js/admin/added-todos.js.
--}}
@php($added = $section['added'])
<div data-added-todos="{{ $section['file'] }}" data-first-number="{{ count($section['todos']) + 1 }}" data-required-room="{{ $added['required_room'] }}" data-guidance-room="{{ \App\Support\AddedTodos::MAX_GUIDANCE }}">
    <input type="hidden" name="workspace[added][{{ $section['file'] }}]" value="{{ \App\Support\AddedTodos::encode($added['items']) }}" data-saved="{{ \App\Support\AddedTodos::encode($added['saved']) }}" data-added-input @disabled($isRestoring)>
    <ol class="flex flex-col gap-4" data-added-list>
        @foreach ($added['items'] as $index => $todo)
            @include('admin.content.partials.added-todo', ['file' => $section['file'], 'index' => $index, 'todo' => $todo, 'types' => $added['types'], 'firstNumber' => count($section['todos']) + 1])
        @endforeach
    </ol>
    <div class="mt-4 flex justify-center">
        <button type="button" data-add-todo class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-[#502D55] bg-white px-4 text-[13px] font-semibold text-[#502D55] transition-colors hover:bg-[#EFE7F1] focus-visible:bg-[#EFE7F1] disabled:cursor-not-allowed disabled:opacity-60 disabled:hover:bg-white {{ $ring }}">
            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
            {{ __('admin.workspace.added.add') }}
        </button>
    </div>
    <div aria-live="polite" class="text-center text-sm leading-6 text-[#6E5B70]">
        @if ($added['types'] !== [])
            <p class="mt-3 hidden" data-required-full>{{ __('admin.workspace.added.required_full') }}</p>
        @endif
        <p class="mt-3 hidden" data-guidance-full>{{ __('admin.workspace.added.guidance_full', ['max' => \App\Support\AddedTodos::MAX_GUIDANCE]) }}</p>
    </div>
</div>
