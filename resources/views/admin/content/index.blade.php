@extends('layouts.admin')

@section('title', __('admin.content.title'))

@section('content')
    <x-admin.page-header :title="__('admin.content.title')" :subtitle="__('admin.content.subtitle')" />

    <div class="space-y-8">
        @foreach ($groups as $templateId => $stages)
            @php $template = $stages->first()->template; @endphp
            <section aria-labelledby="group-{{ $templateId }}" data-content-group>
                <h2 id="group-{{ $templateId }}" class="text-sm font-semibold text-[#2B1730]">
                    {{ $template ? __('catalog.templates.'.$template->slug.'.name') : __('admin.content.stage_zero') }}
                </h2>

                <ul class="mt-3 grid gap-3 md:grid-cols-2">
                    @foreach ($stages as $stage)
                        {{-- Clickable card: one stretched link --}}
                        <li class="relative flex items-center justify-between gap-4 rounded-2xl border border-[#ECE4DC] bg-white px-5 py-4 shadow-sm transition hover:-translate-y-0.5 hover:border-[#935073]/40 hover:shadow-md" data-content-stage="{{ $stage->id }}">
                            <div class="min-w-0">
                                <a href="{{ route('admin.content.edit', $stage) }}" class="font-semibold text-[#2B1730] transition-colors after:absolute after:inset-0 after:rounded-2xl hover:text-[#935073] focus-visible:outline-none focus-visible:after:outline focus-visible:after:outline-2 focus-visible:after:outline-[#935073]">
                                    {{ $stage->localizedTitle() }}
                                </a>
                                <p class="mt-0.5 text-xs text-[#6E5B70]">
                                    {{ trans_choice('admin.content.resource_count', $stage->resources_count, ['count' => $stage->resources_count]) }}
                                    @if ($stage->guide)
                                        · {{ __('admin.content.minutes', ['count' => $stage->guide->estimated_minutes]) }}
                                    @endif
                                </p>
                            </div>
                            <span class="shrink-0 text-sm font-semibold text-[#502D55]" aria-hidden="true">{{ __('admin.content.edit') }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endforeach
    </div>
@endsection
