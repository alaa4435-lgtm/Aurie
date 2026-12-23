<x-guest-layout :title="__('auth.verify_email')">
    <div class="text-center">
        <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-[#F6DBC0]/60 text-[#502D55]" aria-hidden="true">
            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m22 6-10 7L2 6"/><rect x="2" y="4" width="20" height="16" rx="2"/></svg>
        </span>

        <x-auth.heading class="mt-5" :title="__('auth.verify_email')" :description="__('auth.verify_email_description')" />
        <p class="mt-3 text-[15px] leading-7 text-[#6E5B70]">{{ __('auth.verify_email_resend_description') }}</p>
    </div>

    {{-- The controller flashes the code "verification-link-sent"; show a sentence, never the code --}}
    @if (session('status') === 'verification-link-sent')
        <x-auth.session-status class="mt-6" :status="__('auth.verification_link_sent')" />
    @endif

    {{-- The email could not be sent (mail server problem): a calm note, the learner can resend later --}}
    @if (session('mail_error'))
        <p class="mt-6 rounded-xl border border-[#F6DBC0] bg-[#F6DBC0]/40 px-4 py-3 text-sm text-[#2B1730]" role="alert" data-mail-error>{{ session('mail_error') }}</p>
    @endif

    <form method="POST" action="{{ route('verification.send') }}" class="mt-8">
        @csrf
        <x-auth.submit>{{ __('auth.resend_verification_email') }}</x-auth.submit>
    </form>

    {{-- A learner who signed up with the wrong email can log out and register again --}}
    <form method="POST" action="{{ route('logout') }}" class="mt-6 text-center text-[15px] text-[#6E5B70]" data-verify-logout>
        @csrf
        {{ __('auth.wrong_email') }}
        <button type="submit" class="inline-flex min-h-[44px] items-center font-semibold text-[#502D55] transition-colors hover:text-[#935073] focus-visible:rounded focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#935073]">
            {{ __('auth.logout') }}
        </button>
    </form>
</x-guest-layout>
