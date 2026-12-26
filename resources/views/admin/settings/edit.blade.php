@extends('layouts.admin')

@section('title', __('admin.settings.title'))

@php
    $card = 'max-w-3xl overflow-hidden rounded-2xl border border-[#ECE4DC] bg-white shadow-sm';
    $saveButton = 'inline-flex min-h-[44px] items-center rounded-lg bg-[#502D55] px-5 text-sm font-semibold text-white transition-colors hover:bg-[#45264A] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#935073]';
    $describedBy = fn (string $field): string => $field.'-help'.($errors->has($field) ? ' '.$field.'-error' : '');
@endphp

@section('content')
    <x-admin.page-header :title="__('admin.settings.title')" :subtitle="__('admin.settings.subtitle')" />

    <form method="POST" action="{{ route('admin.settings.update') }}" class="{{ $card }}" data-settings-form>
        @csrf
        @method('PUT')

        <div class="px-5 py-5 sm:px-6">
            <h2 class="font-serif text-xl text-[#2B1730]">{{ __('admin.settings.ai_heading') }}</h2>
            <p class="mt-1 text-sm text-[#6E5B70]">{{ __('admin.settings.ai_intro', ['model' => $model]) }}</p>

            @unless ($configured)
                <p class="mt-4 rounded-lg bg-[#F6DBC0]/50 px-3 py-2 text-sm text-[#502D55]" data-no-key>{{ __('admin.settings.no_key') }}</p>
            @endunless
        </div>

        <div class="divide-y divide-[#ECE4DC] border-y border-[#ECE4DC]">
            <x-admin.setting-row for="ai_enabled" :label="__('admin.settings.enabled')" :help="__('admin.settings.enabled_help')">
                <x-admin.switch name="ai_enabled" :checked="old('ai_enabled', $enabled)" :saved="$enabled" />
            </x-admin.setting-row>

            <x-admin.setting-row for="ai_daily_limit" :label="__('admin.settings.daily_limit')" :help="__('admin.settings.daily_limit_help')" :error="$errors->first('ai_daily_limit')">
                <div class="w-24">
                    <x-admin.input id="ai_daily_limit" name="ai_daily_limit" type="number" min="1" max="1000" inputmode="numeric" :value="old('ai_daily_limit', $dailyLimit)" :data-saved="(string) $dailyLimit" :invalid="$errors->has('ai_daily_limit')" :aria-describedby="$describedBy('ai_daily_limit')" />
                </div>
            </x-admin.setting-row>
        </div>

        <div class="flex justify-end px-5 py-4 sm:px-6">
            <button type="submit" data-save-shortcut class="{{ $saveButton }}">{{ __('admin.settings.save') }}</button>
        </div>
    </form>

    {{-- Learner pictures ("My pictures" in the workspace): its own form and Save --}}
    <form method="POST" action="{{ route('admin.settings.pictures') }}" class="mt-6 {{ $card }}" data-picture-settings>
        @csrf
        @method('PUT')

        <div class="px-5 py-5 sm:px-6">
            <h2 class="font-serif text-xl text-[#2B1730]">{{ __('admin.settings.pictures_heading') }}</h2>
            <p class="mt-1 text-sm text-[#6E5B70]">{{ __('admin.settings.pictures_intro') }}</p>
        </div>

        <div class="divide-y divide-[#ECE4DC] border-y border-[#ECE4DC]">
            <x-admin.setting-row for="pictures_enabled" :label="__('admin.settings.pictures_enabled')" :help="__('admin.settings.pictures_enabled_help')">
                <x-admin.switch name="pictures_enabled" :checked="old('pictures_enabled', $pictures['enabled'])" :saved="$pictures['enabled']" />
            </x-admin.setting-row>

            <x-admin.setting-row for="pictures_max_mb" :label="__('admin.settings.pictures_max_mb')" :help="__('admin.settings.pictures_max_mb_help')" :error="$errors->first('pictures_max_mb')">
                <div class="w-24">
                    <x-admin.input id="pictures_max_mb" name="pictures_max_mb" type="number" min="1" max="20" inputmode="numeric" required :value="old('pictures_max_mb', $pictures['maxMb'])" :data-saved="(string) $pictures['maxMb']" :invalid="$errors->has('pictures_max_mb')" :aria-describedby="$describedBy('pictures_max_mb')" />
                </div>
            </x-admin.setting-row>

            <x-admin.setting-row for="pictures_max_count" :label="__('admin.settings.pictures_max_count')" :help="__('admin.settings.pictures_max_count_help')" :error="$errors->first('pictures_max_count')">
                <div class="w-24">
                    <x-admin.input id="pictures_max_count" name="pictures_max_count" type="number" min="1" max="50" inputmode="numeric" required :value="old('pictures_max_count', $pictures['maxCount'])" :data-saved="(string) $pictures['maxCount']" :invalid="$errors->has('pictures_max_count')" :aria-describedby="$describedBy('pictures_max_count')" />
                </div>
            </x-admin.setting-row>

            <x-admin.setting-row :label="__('admin.settings.pictures_types')">
                <ul class="flex flex-wrap justify-end gap-2" aria-label="{{ __('admin.settings.pictures_types') }}" data-picture-types>
                    @foreach (['JPG', 'PNG', 'WebP'] as $type)
                        <li class="rounded-md border border-[#ECE4DC] bg-[#F8F4E9] px-2.5 py-1 text-xs font-semibold text-[#502D55]" dir="ltr">{{ $type }}</li>
                    @endforeach
                </ul>
            </x-admin.setting-row>
        </div>

        <div class="flex justify-end px-5 py-4 sm:px-6">
            <button type="submit" data-save-shortcut="focus" class="{{ $saveButton }}">{{ __('admin.settings.pictures_save') }}</button>
        </div>
    </form>
@endsection

@push('scripts')
    <script src="{{ asset('js/admin/unsaved-warning.js') }}?v={{ filemtime(public_path('js/admin/unsaved-warning.js')) }}"></script>
@endpush
