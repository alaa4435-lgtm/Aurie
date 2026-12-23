@extends('layouts.admin')

@section('title', __('admin.settings.title'))

@section('content')
    <x-admin.page-header :title="__('admin.settings.title')" :subtitle="__('admin.settings.subtitle')" />

    <form method="POST" action="{{ route('admin.settings.update') }}" class="max-w-2xl rounded-2xl border border-[#ECE4DC] bg-white p-5 shadow-sm sm:p-6" data-settings-form>
        @csrf
        @method('PUT')

        <h2 class="font-serif text-xl text-[#2B1730]">{{ __('admin.settings.ai_heading') }}</h2>
        <p class="mt-1 text-sm text-[#6E5B70]">{{ __('admin.settings.ai_intro', ['model' => $model]) }}</p>

        @unless ($configured)
            <p class="mt-4 rounded-lg bg-[#F6DBC0]/50 px-3 py-2 text-sm text-[#502D55]" data-no-key>{{ __('admin.settings.no_key') }}</p>
        @endunless

        <div class="mt-6 space-y-6">
            {{-- A real switch: the hidden 0 is sent when it is off --}}
            <div class="flex items-start justify-between gap-6">
                <div>
                    <label for="ai_enabled" class="text-sm font-medium text-[#2B1730]">{{ __('admin.settings.enabled') }}</label>
                    <p id="ai_enabled-help" class="mt-1 text-xs text-[#6E5B70]">{{ __('admin.settings.enabled_help') }}</p>
                </div>
                <input type="hidden" name="ai_enabled" value="0">
                <input type="checkbox" role="switch" id="ai_enabled" name="ai_enabled" value="1" @checked(old('ai_enabled', $enabled)) aria-describedby="ai_enabled-help"
                       class="peer mt-0.5 h-6 w-11 shrink-0 cursor-pointer appearance-none rounded-full bg-[#ECE4DC] shadow-[inset_0_0_0_1px_#CDB9C7] transition-colors checked:bg-[#502D55] checked:shadow-none focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#935073]
                              before:ms-0.5 before:mt-0.5 before:block before:h-5 before:w-5 before:rounded-full before:bg-white before:shadow before:transition-transform before:content-[''] checked:before:translate-x-5 rtl:checked:before:-translate-x-5">
            </div>

            <x-admin.field for="ai_daily_limit" :label="__('admin.settings.daily_limit')" :help="__('admin.settings.daily_limit_help')" :error="$errors->first('ai_daily_limit')" class="max-w-xs">
                <x-admin.input id="ai_daily_limit" name="ai_daily_limit" type="number" min="1" max="1000" inputmode="numeric" :value="old('ai_daily_limit', $dailyLimit)" :invalid="$errors->has('ai_daily_limit')" aria-describedby="ai_daily_limit-help" />
            </x-admin.field>
        </div>

        <div class="mt-8 flex justify-end">
            <button type="submit" data-save-shortcut class="inline-flex min-h-[44px] items-center rounded-lg bg-[#502D55] px-5 text-sm font-semibold text-white transition-colors hover:bg-[#45264A] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#935073]">{{ __('admin.settings.save') }}</button>
        </div>
    </form>
@endsection
