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
    $kindStyle = 'flex min-h-[44px] cursor-pointer items-center gap-2 rounded-lg border border-[#ECE4DC] bg-white px-3 text-sm font-medium text-[#2B1730] transition-colors hover:bg-[#F8F4E9] has-[:checked]:border-[#502D55] has-[:checked]:bg-[#F8F4E9] has-[:disabled]:cursor-not-allowed has-[:disabled]:opacity-60';
@endphp
<li class="rounded-lg border border-[#ECE4DC] p-4" data-added-todo data-todo-id="{{ $todo['id'] ?? '' }}">
    @if ($errors->has($path))
        <p class="mb-4 text-sm font-medium leading-6 text-[#B91C1C]" data-row-error>{{ $errors->first($path) }}</p>
    @endif

    <div class="flex items-start justify-between gap-3">
        <fieldset class="min-w-0">
            <legend class="sr-only">{{ __('admin.workspace.todos') }}</legend>
            <div class="flex flex-wrap gap-2">
                @foreach ($types === [] ? ['guidance'] : ['guidance', 'required'] as $kind)
                    <label class="{{ $kindStyle }}">
                        <input type="radio" name="{{ $id }}-kind" value="{{ $kind }}" data-kind="{{ $kind }}" aria-describedby="{{ $id }}-{{ $kind }}" @checked($isRequired === ($kind === 'required'))
                               class="h-4 w-4 accent-[#502D55] focus:ring-2 focus:ring-[#935073] focus:ring-offset-2">
                        {{ __("admin.workspace.added.{$kind}") }}
                    </label>
                @endforeach
            </div>
        </fieldset>
        <button type="button" data-remove-todo title="{{ __('admin.workspace.added.remove') }}" class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-lg text-[#6E5B70] transition-colors hover:bg-[#FEE2E2] hover:text-[#B91C1C] {{ $ring }}">
            <span class="sr-only">{{ __('admin.workspace.added.remove') }}</span>
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>
        </button>
    </div>
    <p id="{{ $id }}-guidance" @class(['mt-2 text-sm leading-6 text-[#6E5B70]', 'hidden' => $isRequired]) data-kind-note="guidance">{{ __('admin.workspace.added.guidance_note') }}</p>
    @if ($types !== [])
        <p id="{{ $id }}-required" @class(['mt-2 text-sm leading-6 text-[#6E5B70]', 'hidden' => ! $isRequired]) data-kind-note="required">{{ __('admin.workspace.added.required_note') }}</p>
    @endif

    <div class="mt-4">
        @foreach (\App\Support\GuideLessonTexts::LOCALES as $locale)
            @php($isArabic = $locale === 'ar')
            <div data-locale="{{ $locale }}">
                <label for="{{ $id }}-{{ $locale }}" class="mb-1.5 block text-sm font-medium text-[#2B1730]">{!! str_replace('__N__', '<span data-todo-number>'.(is_int($index) ? $firstNumber + $index : '').'</span>', e(__('admin.workspace.todo', ['number' => '__N__']))) !!}</label>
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
        <div @class(['mt-4 border-t border-[#ECE4DC] pt-4', 'hidden' => ! $isRequired]) data-check-fields>
            <x-admin.field :for="$id.'-type'" :label="__('admin.workspace.added.type')" :error="$error('type')">
                <x-admin.select :id="$id.'-type'" data-todo-field="type" :invalid="(bool) $error('type')">
                    @foreach ($offered as $name => $wanted)
                        <option value="{{ $name }}" data-fields="{{ implode(' ', $wanted) }}" @selected($type === $name)>{{ __("admin.workspace.added.types.{$name}") }}</option>
                    @endforeach
                </x-admin.select>
            </x-admin.field>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                @foreach (array_unique(array_merge([], ...array_values($offered))) as $field)
                    <div @class(['min-w-0', 'hidden' => ! in_array($field, $offered[$type] ?? [], true)]) data-check-field="{{ $field }}">
                        <x-admin.field :for="$id.'-'.$field" :label="$fields[$field]['label']" :help="in_array($field, ['href', 'value'], true) ? __('admin.workspace.added.exact_value') : null" :error="$error($field)">
                            <x-admin.input :id="$id.'-'.$field" :value="$todo[$field] ?? ($field === 'min' ? 1 : '')" :maxlength="$fields[$field]['max']" dir="ltr" spellcheck="false" autocapitalize="off" autocomplete="off" class="font-mono text-left"
                                           :inputmode="$field === 'min' ? 'numeric' : null" :data-todo-field="$field" :aria-describedby="trim((in_array($field, ['href', 'value'], true) ? $id.'-'.$field.'-help ' : '').($error($field) ? $id.'-'.$field.'-error' : '')) ?: null" :invalid="(bool) $error($field)" />
                        </x-admin.field>
                    </div>
                @endforeach
            </div>
            <div class="mt-4">
                <label for="{{ $id }}-example" class="mb-1.5 block text-sm font-medium text-[#2B1730]">{{ __('admin.workspace.added.example') }}</label>
                <div @class(['overflow-hidden rounded-lg bg-[#2A1630] text-left', 'ring-2 ring-[#B91C1C]' => $error('example')]) dir="ltr">
                    <textarea id="{{ $id }}-example" rows="2" maxlength="2000" spellcheck="false" autocapitalize="off" autocomplete="off" dir="ltr" wrap="off" data-auto-height data-todo-field="example" data-example-editor="{{ $file }}"
                              @if ($error('example')) aria-invalid="true" aria-describedby="{{ $id }}-example-error" @endif
                              class="code-font code-input block w-full resize-none overflow-x-auto overflow-y-hidden !whitespace-pre !break-normal border-0 bg-[#2A1630] px-4 py-3 text-left text-[#F3ECE4]">{{ "\n".($todo['example'] ?? '') }}</textarea>
                </div>
                @if ($error('example'))
                    <p id="{{ $id }}-example-error" class="mt-1.5 text-xs font-medium text-[#B91C1C]">{{ $error('example') }}</p>
                @endif
            </div>
        </div>
    @endif
</li>
