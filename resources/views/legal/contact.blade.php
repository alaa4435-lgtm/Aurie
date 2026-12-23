@extends('legal.layout')

@section('title', __('contact.contact_title'))
@section('lead', __('contact.hero_lead'))

@php
    $user = auth()->user();
    [$firstName, $lastName] = array_pad(explode(' ', trim($user?->name ?? ''), 2), 2, '');

    $details = array_filter([
        'phone' => config('app.contact_phone') ? [
            'href' => 'tel:'.preg_replace('/[^\d+]/', '', config('app.contact_phone')),
            'value' => config('app.contact_phone'),
            'icon' => '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92z"/>',
        ] : null,
        'email' => config('app.contact_email') ? [
            'href' => 'mailto:'.config('app.contact_email').'?subject='.rawurlencode(__('contact.email_subject')),
            'value' => config('app.contact_email'),
            'icon' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
        ] : null,
        'address' => config('app.contact_address') ? [
            'href' => null,
            'value' => config('app.contact_address'),
            'icon' => '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0z"/><circle cx="12" cy="10" r="3"/>',
        ] : null,
    ]);

    $topicLinks = [
        'sign_in' => route('password.request'),
        'privacy' => route('privacy'),
    ];

    $fieldClass = 'mt-2 block w-full rounded-lg border border-[#9C8A9E] bg-white px-4 py-3 text-[15px] text-[#2B1730] shadow-none outline-none transition-colors placeholder:text-[#6E5B70] hover:border-[#7A6A7D] focus:border-[#935073] focus:ring-2 focus:ring-[#935073]/20';
@endphp

@section('body')
    <div class="grid gap-14 lg:grid-cols-2 lg:gap-20">

        {{-- Info column --}}
        <div class="max-w-md">
            <h2 class="text-xl font-bold leading-snug text-[#2B1730]">
                {{ __('contact.info_heading') }}
            </h2>
            <p class="mt-4 leading-7 text-[#6E5B70]">{{ __('contact.intro') }}</p>

            @if ($details)
                <dl class="mt-10 space-y-6">
                    @foreach ($details as $type => $detail)
                        <div class="flex items-center gap-4">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-[#F8F4E9] text-[#502D55]" aria-hidden="true">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">{!! $detail['icon'] !!}</svg>
                            </span>
                            <div class="min-w-0">
                                <dt class="text-sm font-semibold text-[#2B1730]">{{ __("contact.{$type}_label") }}</dt>
                                <dd class="mt-0.5 text-[15px] text-[#6E5B70] [overflow-wrap:anywhere]" @if ($type !== 'address') dir="ltr" @endif>
                                    @if ($detail['href'])
                                        <a href="{{ $detail['href'] }}" class="hover:text-[#502D55] transition-colors">{{ $detail['value'] }}</a>
                                    @else
                                        {{ $detail['value'] }}
                                    @endif
                                </dd>
                            </div>
                        </div>
                    @endforeach
                </dl>
            @endif

            <div class="mt-12 border-t border-[#ECE4DC] pt-8">
                <h3 class="text-sm font-semibold text-[#2B1730]">{{ __('contact.topics_heading') }}</h3>
                <ul class="mt-3 space-y-2 text-sm leading-6 text-[#6E5B70] [&_a]:font-medium [&_a]:text-[#935073] [&_a]:transition-colors [&_a:hover]:text-[#502D55]">
                    @foreach (__('contact.topics') as $key => $topic)
                        <li>
                            <span class="font-medium text-[#2B1730]">{{ $topic['title'] }}.</span>
                            {!! __("contact.topics.{$key}.text", [
                                'link' => '<a href="'.e($topicLinks[$key]).'">'.e($topic['link']).'</a>',
                            ]) !!}
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>

        {{-- Form column --}}
        <div>
            <h2 class="text-xl font-bold leading-snug text-[#2B1730]">{{ __('contact.form_heading') }}</h2>
            <p class="mt-2 text-[#6E5B70]">{{ __('contact.form_intro') }}</p>

            @if (session('status') === 'contact-message-sent')
                <p role="status" class="mt-6 flex items-center gap-3 rounded-lg border border-[#935073]/25 bg-[#F8F4E9] px-4 py-3 text-sm font-medium text-[#502D55]">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                    {{ __('contact.sent') }}
                </p>
            @endif

            <form method="POST" action="{{ route('contact.store') }}" class="mt-8 space-y-5" novalidate>
                @csrf

                {{-- Honeypot: hidden from people, filled in by bots --}}
                <div class="hidden" aria-hidden="true">
                    <label for="website">Website</label>
                    <input id="website" type="text" name="website" tabindex="-1" autocomplete="off">
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    @foreach (['first_name' => [$firstName, 'given-name'], 'last_name' => [$lastName, 'family-name']] as $field => [$default, $autocomplete])
                        <div>
                            <label for="{{ $field }}" class="text-sm font-medium text-[#2B1730]">{{ __("contact.{$field}") }}</label>
                            <input
                                id="{{ $field }}" name="{{ $field }}" type="text" required maxlength="100"
                                autocomplete="{{ $autocomplete }}"
                                value="{{ old($field, $default) }}"
                                @error($field) aria-invalid="true" aria-describedby="{{ $field }}-error" @enderror
                                class="{{ $fieldClass }} @error($field) border-[#B91C1C] @enderror"
                            >
                            @error($field)
                                <p id="{{ $field }}-error" class="mt-1.5 text-sm text-[#B91C1C]">{{ $message }}</p>
                            @enderror
                        </div>
                    @endforeach
                </div>

                <div>
                    <label for="email" class="text-sm font-medium text-[#2B1730]">{{ __('contact.email') }}</label>
                    <input
                        id="email" name="email" type="email" required maxlength="255" autocomplete="email" dir="ltr"
                        value="{{ old('email', $user?->email) }}"
                        @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                        class="{{ $fieldClass }} @error('email') border-[#B91C1C] @enderror"
                    >
                    @error('email')
                        <p id="email-error" class="mt-1.5 text-sm text-[#B91C1C]">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="message" class="text-sm font-medium text-[#2B1730]">{{ __('contact.message') }}</label>
                    <textarea
                        id="message" name="message" rows="6" required minlength="10" maxlength="5000"
                        placeholder="{{ __('contact.message_placeholder') }}"
                        @error('message') aria-invalid="true" aria-describedby="message-error" @enderror
                        class="{{ $fieldClass }} resize-y @error('message') border-[#B91C1C] @enderror"
                    >{{ old('message') }}</textarea>
                    @error('message')
                        <p id="message-error" class="mt-1.5 text-sm text-[#B91C1C]">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" class="inline-flex min-h-[44px] items-center justify-center rounded-lg bg-[#502D55] px-7 py-3 text-sm font-semibold text-[#F8F4E9] transition-colors hover:bg-[#3D2143]">
                    {{ __('contact.send') }}
                </button>
            </form>
        </div>
    </div>
@endsection
