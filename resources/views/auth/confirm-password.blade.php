<x-guest-layout :title="__('auth.password_confirm')">
    <x-auth.heading :title="__('auth.password_confirm')" :description="__('auth.confirm_password_message')" />

    <form method="POST" action="{{ route('password.confirm') }}" class="mt-8 space-y-5" novalidate>
        @csrf

        <div>
            <x-form.label for="password" :value="__('auth.password_label')" class="mb-1.5" />
            <x-auth.input id="password" type="password" name="password" required autofocus
                autocomplete="current-password" :placeholder="__('auth.password_placeholder')" icon="lock" />
            <x-form.error id="password-error" :messages="$errors->get('password')" class="mt-1.5" />

            {{-- Same place as on the login screen: under the password field, end-aligned --}}
            <div class="mt-1 text-end">
                <a href="{{ route('password.request') }}" data-forgot-link
                    class="inline-flex min-h-[44px] items-center text-sm font-medium text-[#502D55] transition-colors hover:text-[#935073] focus-visible:rounded focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#935073]">
                    {{ __('auth.forgot_password') }}
                </a>
            </div>
        </div>

        <x-auth.submit>{{ __('auth.confirm') }}</x-auth.submit>
    </form>

    <x-auth.footer-link :href="auth()->user()->dashboardUrl()" :label="__('auth.cancel')" />
</x-guest-layout>
