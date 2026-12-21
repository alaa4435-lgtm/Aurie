{{--
    One resource in the stage editor's list (public/js/admin/stage-editor.js opens, moves and deletes it).
    $key: its key in resources[...]; $saved: the StageResource, or null for a new row; $values: the values to show;
    $deleted: marked to be deleted on save.
--}}
@php
    $id = 'resource-'.$key;
    $name = fn (string $field): string => "resources[{$key}][{$field}]";
    $error = fn (string $field): ?string => $errors->first("resources.{$key}.{$field}") ?: null;
    $isOpen = $errors->has("resources.{$key}.*");
    $types = __('admin.content.types');
    $type = array_key_exists($values['type'] ?? '', $types) ? $values['type'] : 'article';
    $ring = 'focus:outline-none focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#502D55]';
    $iconButton = 'inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-md transition-colors '.$ring;
    $quietButton = 'inline-flex min-h-[44px] items-center gap-2 rounded-lg border border-[#ECE4DC] bg-white px-4 text-sm font-semibold text-[#502D55] transition-colors hover:bg-[#F8F4E9] '.$ring;
@endphp
<li class="bg-white" data-resource-row="{{ $key }}" data-resource-id="{{ $saved?->id }}" @if ($deleted) data-deleted @endif>
    <input type="hidden" name="{{ $name('id') }}" value="{{ $saved?->id }}">

    <div class="group/row flex min-h-[56px] items-center gap-1.5 px-3 py-1.5 transition-colors hover:bg-[#F8F4E9]/60" data-row-summary>
        <button type="button" data-drag-handle class="{{ $iconButton }} cursor-grab touch-none text-[#6E5B70]/40 hover:bg-[#F8F4E9] hover:text-[#502D55] focus-visible:text-[#502D55] active:cursor-grabbing group-hover/row:text-[#6E5B70]">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="9" cy="6" r="1.6"/><circle cx="15" cy="6" r="1.6"/><circle cx="9" cy="12" r="1.6"/><circle cx="15" cy="12" r="1.6"/><circle cx="9" cy="18" r="1.6"/><circle cx="15" cy="18" r="1.6"/></svg>
        </button>

        <button type="button" data-toggle-row aria-expanded="{{ $isOpen ? 'true' : 'false' }}" aria-controls="{{ $id }}-fields"
                class="group flex min-w-0 flex-1 items-center justify-between gap-4 rounded-md px-1.5 py-0.5 text-start {{ $ring }}">
            <span class="min-w-0 flex-1">
                @foreach (['en', 'ar'] as $locale)
                    <span class="block break-words text-sm font-medium leading-5 text-[#2B1730] transition-colors group-hover:text-[#935073]" data-locale="{{ $locale }}"><bdi dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}" data-row-title="{{ $locale }}">{{ filled($values['title_'.$locale] ?? null) ? $values['title_'.$locale] : __('admin.content.untitled') }}</bdi></span>
                @endforeach
                <span class="block truncate text-xs leading-5 text-[#6E5B70] rtl:text-right" dir="ltr" title="{{ $values['url'] ?? '' }}" data-row-url>{{ $values['url'] ?? '' }}</span>
            </span>
            <x-admin.badge class="!py-0.5 !text-[10px]" data-row-type>{{ $types[$type] }}</x-admin.badge>
        </button>

        <button type="button" data-ask-delete class="{{ $iconButton }} text-[#6E5B70] hover:bg-[#FEE2E2] hover:text-[#B91C1C]">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>
        </button>
    </div>

    {{-- Inline confirm --}}
    <div class="hidden flex-wrap items-center justify-between gap-3 bg-[#FEE2E2]/50 px-5 py-3" role="group" aria-labelledby="{{ $id }}-confirm" data-delete-confirm>
        <p id="{{ $id }}-confirm" class="text-sm text-[#2B1730]">{{ __('admin.content.delete_resource_confirm') }}</p>
        <div class="flex gap-2">
            <button type="button" data-cancel-delete class="{{ $quietButton }}">{{ __('admin.cancel') }}</button>
            <button type="button" data-confirm-delete class="inline-flex min-h-[44px] items-center rounded-lg bg-[#B91C1C] px-4 text-sm font-semibold text-white transition-colors hover:bg-[#991B1B] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#B91C1C]">{{ __('admin.delete') }}</button>
        </div>
    </div>

    {{-- Marked as deleted until the save --}}
    <div class="hidden flex-wrap items-center justify-between gap-3 px-5 py-3" data-deleted-note>
        <p class="min-w-0 flex-1 break-words text-sm text-[#6E5B70]">
            @foreach (['en', 'ar'] as $locale)
                <span class="font-semibold" data-locale="{{ $locale }}"><bdi dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}" data-row-title="{{ $locale }}">{{ $values['title_'.$locale] ?? '' }}</bdi></span>
            @endforeach
            <span class="block text-xs">{{ __('admin.content.will_be_deleted') }}</span>
        </p>
        <button type="button" data-undo-delete class="{{ $quietButton }}">{{ __('admin.content.undo') }}</button>
    </div>

    <div id="{{ $id }}-fields" @class(['gap-4 px-5 pb-5 pt-2 sm:grid-cols-2', 'grid' => $isOpen, 'hidden' => ! $isOpen]) data-row-fields>
        @if ($error('id'))
            <p class="text-xs font-medium text-[#B91C1C] sm:col-span-2" data-row-error>{{ $error('id') }}</p>
        @endif

        @foreach (['en' => __('admin.content.english'), 'ar' => __('admin.content.arabic')] as $locale => $language)
            <x-admin.field :for="$id.'-title_'.$locale" :label="__('admin.labels.title').' ('.$language.')'" :error="$error('title_'.$locale)">
                <x-admin.input :id="$id.'-title_'.$locale" :name="$name('title_'.$locale)" :lang="$locale" :dir="$locale === 'ar' ? 'rtl' : 'ltr'" maxlength="255" required :data-title-input="$locale"
                               :data-saved="(string) $saved?->{'title_'.$locale}" :value="$values['title_'.$locale] ?? ''" :invalid="(bool) $error('title_'.$locale)" />
            </x-admin.field>
        @endforeach

        <x-admin.field :for="$id.'-url'" :label="__('admin.labels.url')" :error="$error('url')">
            <x-admin.input :id="$id.'-url'" :name="$name('url')" type="url" dir="ltr" required placeholder="https://" data-url-input
                           :data-saved="(string) $saved?->url" :value="$values['url'] ?? ''" :invalid="(bool) $error('url')" />
        </x-admin.field>

        <x-admin.field :for="$id.'-type'" :label="__('admin.labels.type')" :error="$error('type')">
            <x-admin.select :id="$id.'-type'" :name="$name('type')" data-type-input :data-saved="$saved?->type ?? 'article'" :invalid="(bool) $error('type')">
                @foreach ($types as $option => $label)
                    <option value="{{ $option }}" @selected($type === $option)>{{ $label }}</option>
                @endforeach
            </x-admin.select>
        </x-admin.field>

        {{-- The same move without dragging --}}
        <div class="flex gap-2 sm:col-span-2">
            <button type="button" data-move="-1" class="{{ $quietButton }}">{{ __('admin.content.move_up') }}</button>
            <button type="button" data-move="1" class="{{ $quietButton }}">{{ __('admin.content.move_down') }}</button>
        </div>
    </div>
</li>
