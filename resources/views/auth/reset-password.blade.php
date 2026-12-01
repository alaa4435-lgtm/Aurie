<x-guest-layout :title="__('auth.reset_password')">
    <x-auth.heading :title="__('auth.reset_password')" :description="__('auth.reset_password_description')" />

    <form method="POST" action="{{ route('password.store') }}" class="mt-8 space-y-5" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div>
            <x-form.label for="email" :value="__('auth.email_address')" class="mb-1.5" />
            <x-auth.input id="email" type="email" name="email" :value="old('email', $request->email)" required autofocus
                autocomplete="username" :placeholder="__('auth.example_email')" icon="email" />
            <x-form.error id="email-error" :messages="$errors->get('email')" class="mt-1.5" />
        </div>

        <div>
            <x-form.label for="password" :value="__('auth.new_password')" class="mb-1.5" />
            <x-auth.input id="password" type="password" name="password" required autocomplete="new-password"
                :placeholder="__('auth.password_placeholder')" icon="password" describedby="password-hint" />
            <p id="password-hint" class="mt-1.5 text-sm text-[#6E5B70]">{{ __('auth.password_hint') }}</p>
            <x-form.error id="password-error" :messages="$errors->get('password')" class="mt-1" />
        </div>

        <div>
            <x-form.label for="password_confirmation" :value="__('auth.confirm_new_password')" class="mb-1.5" />
            <x-auth.input id="password_confirmation" type="password" name="password_confirmation" required
                autocomplete="new-password" :placeholder="__('auth.password_placeholder')" icon="password" />
            <x-form.error id="password_confirmation-error" :messages="$errors->get('password_confirmation')" class="mt-1.5" />
        </div>

        <x-auth.submit>{{ __('auth.reset_password_button') }}</x-auth.submit>
    </form>

    <x-auth.footer-link :href="route('login')" :label="__('auth.back_to_login')" />
</x-guest-layout>
