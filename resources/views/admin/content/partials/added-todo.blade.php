{{--
    One to-do the admin added: guidance or required, its text in both languages, and for a required one its check and an
    example that passes it. Its boxes have no name: added-todos.js writes them into the list's hidden field.
    $file, $index ("__TODO__": the template of a new one), $todo, $types: the checks this file offers (none for script.js),
    $firstNumber: the number after the original to-dos.
--}}
@php
    $id = "added-{$file}-{$index}";
    $isRequired = (bool) ($todo['required'] ?? false);
    $type = $todo['type'] ?? $types[0] ?? '';
    $path = "workspace.added.{$file}.{$index}";
    $error = fn (string $field): ?string => $errors->first("{$path}.{$field}") ?: null;
    $fields = [
        'selector' => ['label' => __('admin.workspace.added.selector'), 'max' => 200],
        'min' => ['label' => __('admin.workspace.added.min'), 'max' => 2],
        'href' => ['label' => __('admin.workspace.added.href'), 'max' => 200],
        'property' => ['label' => __('admin.workspace.added.property'), 'max' => 100],
        'value' => ['label' => __('admin.workspace.added.value'), 'max' => 200],
    ];
    $offered = array_intersect_key(\App\Support\AddedTodos::TYPES[$file] ?? [], array_flip($types));
@endphp
<li class="rounded-xl border border-[#ECE4DC] bg-white p-3 sm:p-4" data-added-todo data-todo-id="{{ $todo['id'] ?? '' }}">
    @if ($errors->has($path))
        <p class="mb-4 text-sm font-medium leading-6 text-[#B91C1C]" data-row-error>{{ $errors->first($path) }}</p>
    @endif

    {{-- Header: the number, "Required" (off = guidance; script.js has no checks, so no switch), delete --}}
    <div class="flex items-center gap-2">
        <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#502D55] text-xs font-semibold leading-none text-white" aria-hidden="true" data-todo-number>{{ is_int($index) ? $firstNumber + $index : '' }}</span>
        <span id="{{ $id }}-title" class="min-w-0 text-sm font-semibold text-[#2B1730]">{!! str_replace('__N__', '<span data-todo-number>'.(is_int($index) ? $firstNumber + $index : '').'</span>', e(__('admin.workspace.todo', ['number' => '__N__']))) !!}</span>
        <div class="ms-auto flex shrink-0 items-center gap-1">
            @if ($types !== [])
                <label class="relative inline-flex min-h-[36px] cursor-pointer items-center gap-2 px-1 text-[13px] font-medium text-[#2B1730] has-[:disabled]:cursor-not-allowed has-[:disabled]:opacity-60" data-required-switch>
                    <span id="{{ $id }}-switch">{{ __('admin.workspace.added.required') }}</span>
                    <input type="checkbox" role="switch" data-kind="required" aria-labelledby="{{ $id }}-switch {{ $id }}-title" aria-describedby="{{ $id }}-{{ $isRequired ? 'required' : 'guidance' }}" @checked($isRequired) class="peer sr-only">
                    <span aria-hidden="true" class="relative h-5 w-9 shrink-0 rounded-full border border-[#6E5B70] bg-white transition-colors after:absolute after:start-[3px] after:top-[3px] after:h-3 after:w-3 after:rounded-full after:bg-[#6E5B70] after:transition-transform after:content-[''] peer-checked:border-[#502D55] peer-checked:bg-[#502D55] peer-checked:after:translate-x-4 peer-checked:after:bg-white rtl:peer-checked:after:-translate-x-4 peer-focus-visible:outline peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-[#502D55] motion-reduce:transition-none motion-reduce:after:transition-none"></span>
                </label>
            @endif
            <button type="button" data-remove-todo title="{{ __('admin.workspace.added.remove') }}" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-[#B91C1C]/80 transition-colors hover:bg-[#FEE2E2] hover:text-[#B91C1C] {{ $ring }}">
                <span class="sr-only">{{ __('admin.workspace.added.remove') }}</span>
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>
            </button>
        </div>
    </div>
    <p id="{{ $id }}-guidance" @class(['mt-1.5 text-xs leading-5 text-[#6E5B70]', 'hidden' => $isRequired]) data-kind-note="guidance">{{ __('admin.workspace.added.guidance_note') }}</p>
    @if ($types !== [])
        <p id="{{ $id }}-required" @class(['mt-1.5 text-xs leading-5 text-[#6E5B70]', 'hidden' => ! $isRequired]) data-kind-note="required">{{ __('admin.workspace.added.required_note') }}</p>
    @endif

    <div class="mt-3">
        @foreach (\App\Support\GuideLessonTexts::LOCALES as $locale)
            @php($isArabic = $locale === 'ar')
            <div data-locale="{{ $locale }}">
                <label for="{{ $id }}-{{ $locale }}" class="sr-only">{!! str_replace('__N__', '<span data-todo-number>'.(is_int($index) ? $firstNumber + $index : '').'</span>', e(__('admin.workspace.todo', ['number' => '__N__']))) !!}</label>
                @if ($isArabic)
                    <div id="{{ $id }}-reference" dir="ltr" lang="en" class="mb-2 flex items-start gap-2.5 rounded-lg border border-dashed border-[#B9A5BA] px-3 py-2 text-left text-sm leading-6 text-[#6E5B70]">
                        <span class="mt-1 shrink-0 rounded bg-[#EFE7F1] px-1.5 py-0.5 text-[10px] font-semibold leading-none text-[#502D55]">EN</span>
                        <p class="min-w-0 whitespace-pre-line break-words" data-workspace-reference="{{ $id }}-en">{{ $todo['en'] ?? '' }}</p>
                    </div>
                @endif
                <x-admin.textarea :id="$id.'-'.$locale" :lang="$locale" :dir="$isArabic ? 'rtl' : 'ltr'" rows="2" maxlength="2000" class="block resize-none overflow-hidden" data-auto-height :data-todo-field="$locale"
                                  :placeholder="__('admin.content.lessons.write_'.($isArabic ? 'arabic' : 'english'))"
                                  :aria-describedby="trim(($isArabic ? $id.'-reference ' : '').($error($locale) ? $id.'-'.$locale.'-error' : '')) ?: null" :invalid="(bool) $error($locale)">{{ $todo[$locale] ?? '' }}</x-admin.textarea>
                @if ($error($locale))
                    <p id="{{ $id }}-{{ $locale }}-error" class="mt-1.5 text-xs font-medium text-[#B91C1C]">{{ $error($locale) }}</p>
                @endif
            </div>
        @endforeach
    </div>

    @if ($types !== [])
        <div @class(['mt-3 border-t border-[#ECE4DC] pt-3', 'hidden' => ! $isRequired]) data-check-fields>
            <x-admin.field :for="$id.'-type'" :label="__('admin.workspace.added.type')" :error="$error('type')">
                <x-admin.select :id="$id.'-type'" data-todo-field="type" :invalid="(bool) $error('type')">
                    @foreach ($offered as $name => $wanted)
                        <option value="{{ $name }}" data-fields="{{ implode(' ', $wanted) }}" @selected($type === $name)>{{ __("admin.workspace.added.types.{$name}") }}</option>
                    @endforeach
                </x-admin.select>
            </x-admin.field>
            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                @foreach (array_unique(array_merge([], ...array_values($offered))) as $field)
                    <div @class(['min-w-0', 'hidden' => ! in_array($field, $offered[$type] ?? [], true)]) data-check-field="{{ $field }}">
                        <x-admin.field :for="$id.'-'.$field" :label="$fields[$field]['label']" :help="in_array($field, ['href', 'value'], true) ? __('admin.workspace.added.exact_value') : null" :error="$error($field)">
                            <x-admin.input :id="$id.'-'.$field" :value="$todo[$field] ?? ($field === 'min' ? 1 : '')" :maxlength="$fields[$field]['max']" dir="ltr" spellcheck="false" autocapitalize="off" autocomplete="off" class="font-mono text-left"
                                           :inputmode="$field === 'min' ? 'numeric' : null" :data-todo-field="$field" :aria-describedby="trim((in_array($field, ['href', 'value'], true) ? $id.'-'.$field.'-help ' : '').($error($field) ? $id.'-'.$field.'-error' : '')) ?: null" :invalid="(bool) $error($field)" />
                        </x-admin.field>
                    </div>
                @endforeach
            </div>
            <div class="mt-3">
                <label for="{{ $id }}-example" class="mb-1.5 block text-sm font-medium text-[#2B1730]">{{ __('admin.workspace.added.example') }}</label>
                {{-- Left to right in Arabic too. added-todos.js puts a ready example of the chosen check under the placeholder's sentence --}}
                <div @class(['cursor-text overflow-hidden rounded-lg border-2 bg-[#2A1630] text-left transition-shadow focus-within:ring-2 focus-within:ring-[#935073] focus-within:ring-offset-2', 'border-[#B9A5BA]' => ! $error('example'), 'border-[#B91C1C]' => $error('example')]) dir="ltr" data-example-box>
                    <textarea id="{{ $id }}-example" rows="2" maxlength="2000" spellcheck="false" autocapitalize="off" autocomplete="off" dir="ltr" wrap="off" data-auto-height data-todo-field="example" data-example-editor="{{ $file }}"
                              placeholder="{{ __('admin.workspace.added.example_placeholder') }}" aria-describedby="{{ $id }}-example-help{{ $error('example') ? " {$id}-example-error" : '' }}" @if ($error('example')) aria-invalid="true" @endif
                              class="code-font code-input block w-full resize-none overflow-x-auto overflow-y-hidden !whitespace-pre !break-normal border-0 bg-[#2A1630] px-4 py-3 text-left text-[#F3ECE4] placeholder:whitespace-pre-wrap placeholder:text-[#B9A5BA] placeholder:opacity-100 placeholder:[-webkit-text-fill-color:#B9A5BA] focus:outline-none focus:ring-0">{{ "\n".($todo['example'] ?? '') }}</textarea>
                </div>
                <p id="{{ $id }}-example-help" class="mt-1.5 text-xs text-[#6E5B70]">{{ __('admin.workspace.added.example_help') }}</p>
                @if ($error('example'))
                    <p id="{{ $id }}-example-error" class="mt-1.5 text-xs font-medium text-[#B91C1C]">{{ $error('example') }}</p>
                @endif
            </div>
        </div>
    @endif
</li>
