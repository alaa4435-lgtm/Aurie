<x-guest-layout :title="__('auth.forgot_password')">
    <x-auth.heading :title="__('auth.forgot_password')" :description="__('auth.forgot_password_description')" />

    <x-auth.session-status class="mt-5" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="mt-8 space-y-5" novalidate>
        @csrf

        <div>
            <x-form.label for="email" :value="__('auth.email_address')" class="mb-1.5" />
            <x-auth.input id="email" type="email" name="email" :value="old('email', auth()->user()?->email)" required autofocus
                autocomplete="username" :placeholder="__('auth.example_email')" icon="email" />
            <x-form.error id="email-error" :messages="$errors->get('email')" class="mt-1.5" />
        </div>

        <x-auth.submit>{{ __('auth.send_password_reset_link') }}</x-auth.submit>
    </form>

    <x-auth.footer-link :prompt="__('auth.remember_password')" :href="route('login')" :label="__('auth.login')" />
</x-guest-layout>
