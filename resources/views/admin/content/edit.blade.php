@extends('layouts.admin')

@section('title', $stage->localizedTitle().' | '.__('admin.content.title'))

@php
    $guide = $stage->guide;
    $lines = fn (string $field): string => old($field, implode("\n", $guide?->{$field} ?? []));
    $newBag = \App\Http\Requests\Admin\StageResourceRequest::errorBagFor(null);
    $saveButton = 'inline-flex min-h-[44px] items-center gap-2 rounded-lg bg-[#502D55] px-5 text-sm font-semibold text-white transition-colors hover:bg-[#3F2244] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#935073]';
    $quietButton = 'inline-flex min-h-[44px] items-center gap-2 rounded-lg border border-[#ECE4DC] bg-white px-4 text-sm font-semibold text-[#502D55] transition-colors hover:bg-[#F8F4E9] focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#935073]';
@endphp

@section('content')
    <x-admin.page-header :title="$stage->localizedTitle()"
                         :subtitle="$stage->template ? __('catalog.templates.'.$stage->template->slug.'.name') : __('admin.content.stage_zero')"
                         :back="route('admin.content.index')" :back-label="__('admin.content.back')" />

    {{-- Guide text, English | Arabic --}}
    <section aria-labelledby="guide-heading" class="rounded-2xl border border-[#ECE4DC] bg-white p-5 shadow-sm sm:p-6">
        <h2 id="guide-heading" class="font-serif text-2xl text-[#2B1730]">{{ __('admin.content.guide') }}</h2>
        <p class="mt-1 text-sm text-[#6E5B70]">{{ $guide ? __('admin.content.guide_help') : __('admin.content.no_guide') }}</p>

        <form method="POST" action="{{ route('admin.content.guide.update', $stage) }}" class="mt-6" data-guide-form novalidate>
            @csrf
            @method('PUT')

            <div class="grid gap-6 lg:grid-cols-2">
                @foreach (['en' => __('admin.content.english'), 'ar' => __('admin.content.arabic')] as $locale => $language)
                    <fieldset class="space-y-5 rounded-xl bg-[#F8F4E9]/60 p-4 sm:p-5">
                        <legend class="sr-only">{{ $language }}</legend>
                        <p class="text-xs font-bold uppercase tracking-wider text-[#935073] rtl:tracking-normal" aria-hidden="true">{{ $language }}</p>

                        <x-admin.field for="objective_{{ $locale }}" :label="__('admin.labels.objective')" :error="$errors->first('objective_'.$locale)">
                            <x-admin.textarea id="objective_{{ $locale }}" name="objective_{{ $locale }}" lang="{{ $locale }}" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}" rows="3" required :invalid="$errors->has('objective_'.$locale)">{{ old('objective_'.$locale, $guide?->{'objective_'.$locale}) }}</x-admin.textarea>
                        </x-admin.field>

                        @foreach (['concepts', 'requirements'] as $list)
                            @php $field = $list.'_'.$locale; @endphp
                            <x-admin.field :for="$field" :label="__('admin.labels.'.$list)" :help="__('admin.content.one_per_line')"
                                           :error="$errors->first($field) ?: $errors->first($field.'.*')">
                                <x-admin.textarea :id="$field" :name="$field" lang="{{ $locale }}" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}" rows="5" required aria-describedby="{{ $field }}-help"
                                                  :invalid="$errors->has($field) || $errors->has($field.'.*')">{{ $lines($field) }}</x-admin.textarea>
                            </x-admin.field>
                        @endforeach
                    </fieldset>
                @endforeach
            </div>

            <div class="mt-6 flex flex-wrap items-end justify-between gap-4">
                <x-admin.field for="estimated_minutes" :label="__('admin.labels.estimated_minutes')" :error="$errors->first('estimated_minutes')" class="w-48">
                    <x-admin.input id="estimated_minutes" name="estimated_minutes" type="number" min="1" max="240" required
                                   :value="old('estimated_minutes', $guide?->estimated_minutes ?? 15)" :invalid="$errors->has('estimated_minutes')" />
                </x-admin.field>

                <button type="submit" class="{{ $saveButton }}">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                    {{ __('admin.save') }}
                </button>
            </div>
        </form>
    </section>

    {{-- Learning resources --}}
    <section aria-labelledby="resources-heading" class="mt-8 rounded-2xl border border-[#ECE4DC] bg-white p-5 shadow-sm sm:p-6">
        <h2 id="resources-heading" class="font-serif text-2xl text-[#2B1730]">{{ __('admin.content.resource_list') }}</h2>

        @if ($stage->resources->isEmpty())
            <p class="mt-2 text-sm text-[#6E5B70]">{{ __('admin.content.no_resources') }}</p>
        @endif

        <div class="mt-6 space-y-4">
            @foreach ($stage->resources as $resource)
                @php
                    $bag = \App\Http\Requests\Admin\StageResourceRequest::errorBagFor($resource->id);
                    $failed = $errors->hasBag($bag);
                    $value = fn (string $field) => $failed ? old($field) : $resource->{$field};
                @endphp
                <form method="POST" action="{{ route('admin.content.resources.update', [$stage, $resource]) }}"
                      class="rounded-xl border border-[#ECE4DC] p-4 sm:p-5" data-resource-form="{{ $resource->id }}" novalidate>
                    @csrf
                    @method('PUT')
                    @include('admin.content.partials.resource-fields', ['prefix' => 'resource-'.$resource->id, 'errorsBag' => $errors->getBag($bag), 'value' => $value])

                    <div class="mt-4 flex flex-wrap justify-end gap-3">
                        <button type="button" data-open-dialog="delete-resource-{{ $resource->id }}" class="{{ $quietButton }} text-[#B91C1C] hover:bg-[#FEE2E2]">
                            {{ __('admin.delete') }}
                        </button>
                        <button type="submit" class="{{ $quietButton }}">{{ __('admin.save') }}</button>
                    </div>
                </form>

                <x-admin.confirm id="delete-resource-{{ $resource->id }}" :action="route('admin.content.resources.destroy', [$stage, $resource])" method="DELETE"
                                 :title="__('admin.content.delete_resource_title', ['title' => app()->getLocale() === 'ar' ? $resource->title_ar : $resource->title_en])" :confirm="__('admin.delete')" danger>
                    {{ __('admin.content.delete_resource_text') }}
                </x-admin.confirm>
            @endforeach

            {{-- Add a resource --}}
            @php $failedNew = $errors->hasBag($newBag); @endphp
            <form method="POST" action="{{ route('admin.content.resources.store', $stage) }}"
                  class="rounded-xl border border-dashed border-[#935073]/40 bg-[#F8F4E9]/60 p-4 sm:p-5" data-resource-form="new" novalidate>
                @csrf
                <h3 class="mb-4 text-sm font-semibold text-[#2B1730]">{{ __('admin.content.add_resource') }}</h3>
                @include('admin.content.partials.resource-fields', ['prefix' => 'resource-new', 'errorsBag' => $errors->getBag($newBag), 'value' => fn (string $field) => $failedNew ? old($field) : null])

                <div class="mt-4 flex justify-end">
                    <button type="submit" class="{{ $quietButton }}">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                        {{ __('admin.content.add') }}
                    </button>
                </div>
            </form>
        </div>
    </section>
@endsection
