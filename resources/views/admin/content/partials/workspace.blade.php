{{--
    The "Workspace" tab of the stage editor: the build step's instructions, to-do labels, optional steps and starter code
    (stage_builds). The checks are shown in words only; their rules are never sent. "Restore original" marks a section:
    its boxes are switched off and the server puts the seeder's value back on "Save all".
    $workspace: ContentManagementController::workspaceSections(). Script: public/js/admin/stage-editor.js.
--}}
@php
    $ring = 'focus:outline-none focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#502D55]';
    $smallTitle = 'text-[11px] font-semibold uppercase tracking-[0.08em] text-[#502D55] rtl:text-[13px] rtl:tracking-normal';
    $quietButton = 'inline-flex h-8 shrink-0 items-center rounded-lg border border-[#ECE4DC] bg-white px-3 text-[13px] font-semibold text-[#502D55] transition-colors hover:bg-[#F8F4E9] '.$ring;
    $byType = collect($workspace)->groupBy('type');
    $steps = $byType->get('step', collect());
    // Panel => its sections: every step and optional step alone, all starter files together
    $panels = $steps->concat($byType->get('extras', collect()))->mapWithKeys(fn (array $section): array => [$section['key'] => [$section]])
        ->put('starter', $byType->get('starter', collect())->all());
    $title = fn (string $panel, array $sections): string => match (true) {
        $panel === 'starter' => __('admin.workspace.starter'),
        $sections[0]['type'] === 'extras' => $sections[0]['file_name'],
        default => __('admin.workspace.step', ['number' => $steps->search(fn (array $step): bool => $step['key'] === $panel) + 1]),
    };
@endphp

<input type="hidden" name="workspace[confirmed]" value="" data-confirmed-input>
<div class="grid grid-cols-[minmax(0,1fr)] lg:grid-cols-[15rem_minmax(0,1fr)]">
    <nav aria-label="{{ __('admin.workspace.list') }}" class="border-b border-[#ECE4DC] p-3 lg:border-b-0 lg:border-e">
        <ul class="flex gap-1 overflow-x-auto lg:flex-col lg:overflow-visible">
            @foreach ($panels as $panel => $sections)
                @php $isExtra = $sections[0]['type'] === 'extras'; @endphp
                @if ($isExtra && $sections[0]['key'] === $byType['extras'][0]['key'])
                    <li class="hidden px-3 pb-1 pt-3 text-xs font-semibold text-[#935073] lg:block" aria-hidden="true">{{ __('workspace.extras_title') }}</li>
                @endif
                <li @class(['shrink-0', 'lg:mt-2 lg:border-t lg:border-[#ECE4DC] lg:pt-2' => $panel === 'starter'])>
                    <button type="button" data-show-workspace="{{ $panel }}" aria-current="{{ $loop->first ? 'true' : 'false' }}" aria-controls="workspace-panel-{{ $panel }}"
                            class="flex min-h-[44px] w-full items-center gap-2 whitespace-nowrap rounded-lg px-3 py-2 text-start text-sm text-[#6E5B70] transition-colors hover:bg-[#F8F4E9] hover:text-[#502D55] aria-[current=true]:bg-[#F8F4E9] aria-[current=true]:font-semibold aria-[current=true]:text-[#502D55] {{ $ring }}">
                        @if ($isExtra)
                            <span class="lg:sr-only">{{ __('workspace.extras_title') }} ·</span>
                        @endif
                        <span>{{ $title($panel, $sections) }}</span>
                        @if ($sections[0]['type'] === 'step' && $sections[0]['file_name'])
                            <span class="font-mono text-xs font-normal" dir="ltr">{{ $sections[0]['file_name'] }}</span>
                        @endif
                        @if (collect($sections)->contains('is_edited', true))
                            <span class="ms-auto h-2 w-2 shrink-0 rounded-full bg-[#166534]" title="{{ __('admin.content.lessons.edited') }}"><span class="sr-only">{{ __('admin.content.lessons.edited') }}</span></span>
                        @endif
                    </button>
                </li>
            @endforeach
        </ul>
    </nav>

    <div class="min-w-0">
        @foreach ($panels as $panel => $sections)
            <section id="workspace-panel-{{ $panel }}" @class(['flex-col gap-6 px-5 py-6 sm:px-6', 'flex' => $loop->first, 'hidden' => ! $loop->first]) data-workspace-panel="{{ $panel }}" aria-labelledby="workspace-title-{{ $panel }}">
                <header>
                    <h2 id="workspace-title-{{ $panel }}" class="font-serif text-xl leading-7 text-[#2B1730]">
                        @if ($sections[0]['type'] === 'extras')
                            {{ __('workspace.extras_title') }} · <bdi dir="ltr">{{ $sections[0]['file_name'] }}</bdi>
                        @else
                            {{ $title($panel, $sections) }}@if ($sections[0]['type'] === 'step' && $sections[0]['file_name']) · <bdi dir="ltr">{{ $sections[0]['file_name'] }}</bdi>@endif
                        @endif
                    </h2>
                    <p class="mt-1 text-sm text-[#6E5B70]">{{ $panel === 'starter' ? __('admin.workspace.learners_keep') : __('admin.workspace.'.($sections[0]['type'] === 'extras' ? 'extras_note' : 'step_note')) }}</p>
                </header>

                @foreach ($sections as $section)
                    @php $isRestoring = $section['is_restoring']; @endphp
                    <div data-restore-box="{{ $section['key'] }}">
                        @if ($section['is_edited'])
                            <input type="hidden" name="workspace[restore][]" value="{{ $section['key'] }}" data-saved="" data-restore-input @disabled(! $isRestoring)>
                            <div @class(['items-center justify-between gap-3 rounded-lg border border-dashed border-[#B9A5BA] px-4 py-3 text-sm text-[#6E5B70]', 'flex' => $isRestoring, 'hidden' => ! $isRestoring]) data-restore-note>
                                <p>@if ($section['type'] === 'starter')<bdi dir="ltr" class="font-mono text-xs">{{ $section['file_name'] }}</bdi>: @endif{{ __('admin.workspace.restore_note') }}</p>
                                <button type="button" data-undo-section class="{{ $quietButton }}">{{ __('admin.content.undo') }}</button>
                            </div>
                        @endif

                        <div @class(['flex-col gap-6', 'flex' => ! $isRestoring, 'hidden' => $isRestoring]) data-restore-body>
                            @if ($section['is_edited'])
                                <div class="-mb-3 flex items-center gap-3">
                                    <x-admin.badge tone="peach">{{ __('admin.content.lessons.edited') }}</x-admin.badge>
                                    <button type="button" data-restore-section class="{{ $quietButton }}">{{ __('admin.workspace.restore') }}@if ($section['type'] === 'starter')<span class="sr-only">: {{ $section['file_name'] }}</span>@endif</button>
                                </div>
                            @endif

                            @if ($section['instruction'])
                                <div>
                                    @include('admin.content.partials.workspace-text', ['label' => __('admin.workspace.instruction'), 'texts' => $section['instruction'], 'disabled' => $isRestoring])
                                </div>
                            @endif

                            @foreach ($section['extras'] as $extra)
                                <div>
                                    @include('admin.content.partials.workspace-text', ['label' => __('admin.workspace.extra'), 'texts' => $extra, 'disabled' => $isRestoring])
                                </div>
                            @endforeach

                            @if ($section['todos'] !== [])
                                <div>
                                    <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
                                        <h3 class="{{ $smallTitle }}">{{ __('admin.workspace.todos') }}</h3>
                                        @if ($section['added'] !== null)
                                            {{-- The same as the button under the list (added-todos.js), without scrolling past the original to-dos --}}
                                            <button type="button" data-add-todo-top="{{ $section['file'] }}" class="inline-flex h-8 shrink-0 items-center gap-1.5 rounded-lg bg-[#502D55] px-3 text-[13px] font-semibold text-white transition-colors hover:bg-[#3F2244] disabled:pointer-events-none disabled:opacity-40 {{ $ring }}">
                                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                                                {{ __('admin.workspace.added.add') }}
                                            </button>
                                        @endif
                                    </div>
                                    <ol class="mt-3 flex flex-col divide-y divide-[#ECE4DC] border-y border-[#ECE4DC]">
                                        @foreach ($section['todos'] as $todo)
                                            <li class="py-4" data-todo>
                                                @include('admin.content.partials.workspace-text', ['label' => __('admin.workspace.todo', ['number' => $loop->iteration]), 'texts' => $todo['texts'], 'disabled' => $isRestoring])
                                                <p class="mt-3 text-xs font-semibold text-[#6E5B70]">{{ __('admin.workspace.checks_title') }}</p>
                                                <ul class="mt-1 list-disc space-y-1 ps-5 text-sm leading-6 text-[#6E5B70]">
                                                    @foreach ($todo['checks'] as $check)
                                                        <li class="break-words">{{ \App\Support\GuideText::format($check) }}</li>
                                                    @endforeach
                                                </ul>
                                                @if ($todo['missing'])
                                                    <div class="mt-4">
                                                        @include('admin.content.partials.workspace-text', ['label' => __('ai.still_missing'), 'texts' => $todo['missing'], 'disabled' => $isRestoring])
                                                    </div>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ol>
                                </div>
                            @endif

                            @if ($section['added'] !== null)
                                @include('admin.content.partials.added-todos')
                            @endif

                            @if ($section['type'] === 'step' && $section['todos'] !== [])
                                <div class="rounded-lg bg-[#F8F4E9] px-4 py-3 text-sm leading-6 text-[#6E5B70]" data-checks-note>
                                    <p>{{ __('admin.workspace.checks_note') }}</p>
                                    @if ($section['names'] !== [])
                                        <p class="mt-3 text-xs font-semibold text-[#502D55]">{{ __('admin.workspace.names') }}</p>
                                        <ul class="mt-1.5 flex flex-wrap gap-1.5" data-required-names>
                                            @foreach ($section['names'] as $name)
                                                <li class="rounded border border-[#ECE4DC] bg-white px-1.5 font-mono text-xs leading-6 text-[#502D55]"><bdi dir="ltr">{{ $name }}</bdi></li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </div>
                            @endif

                            @if ($section['code'])
                                @php
                                    $id = 'workspace-'.$section['key'];
                                    $error = $errors->first('workspace.starter.'.$section['file']) ?: null;
                                @endphp
                                <div>
                                    <label for="{{ $id }}" class="mb-2 block font-mono text-xs font-semibold text-[#502D55]"><bdi dir="ltr">{{ $section['file_name'] }}</bdi></label>
                                    <div @class(['overflow-hidden rounded-lg bg-[#2A1630] text-left', 'ring-2 ring-[#B91C1C]' => $error]) dir="ltr">
                                        <textarea id="{{ $id }}" name="workspace[starter][{{ $section['file'] }}]" rows="4" spellcheck="false" autocapitalize="off" autocomplete="off" dir="ltr" wrap="off" data-starter-editor="{{ $section['file'] }}" data-auto-height data-saved="{{ $section['code']['saved'] }}"
                                                  aria-describedby="{{ $id }}-{{ $error ? 'error' : 'note' }}" @if ($error) aria-invalid="true" @endif @disabled($isRestoring)
                                                  class="code-font code-input block w-full resize-none overflow-x-auto overflow-y-hidden !whitespace-pre !break-normal border-0 bg-[#2A1630] px-4 py-3 text-left text-[#F3ECE4]">{{ "\n".$section['code']['value'] }}</textarea>
                                    </div>
                                    @if ($error)
                                        <p id="{{ $id }}-error" class="mt-1.5 text-xs font-medium text-[#B91C1C]">{{ $error }}</p>
                                    @else
                                        <p id="{{ $id }}-note" class="mt-1.5 text-xs text-[#6E5B70]">{{ __('admin.workspace.size_note', ['size' => \App\Http\Requests\SaveStageCodeRequest::MAX_KILOBYTES]) }}</p>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </section>
        @endforeach
    </div>
</div>
