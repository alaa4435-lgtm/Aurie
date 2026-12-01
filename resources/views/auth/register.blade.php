<x-guest-layout :title="__('auth.register')">
    <x-auth.heading :title="__('auth.create_account', ['app' => config('app.name', 'Aurie')])" />

    <form method="POST" action="{{ route('register') }}" class="mt-8 space-y-5" novalidate>
        @csrf

        <div>
            <x-form.label for="name" :value="__('auth.name')" class="mb-1.5" />
            <x-auth.input id="name" type="text" name="name" :value="old('name')" required autofocus
                autocomplete="name" :placeholder="__('auth.your_name')" icon="user" />
            <x-form.error id="name-error" :messages="$errors->get('name')" class="mt-1.5" />
        </div>

        <div>
            <x-form.label for="email" :value="__('auth.email_address')" class="mb-1.5" />
            <x-auth.input id="email" type="email" name="email" :value="old('email')" required
                autocomplete="username" :placeholder="__('auth.example_email')" icon="email" />
            <x-form.error id="email-error" :messages="$errors->get('email')" class="mt-1.5" />
        </div>

        <div>
            <x-form.label for="password" :value="__('auth.password_label')" class="mb-1.5" />
            <x-auth.input id="password" type="password" name="password" required autocomplete="new-password"
                :placeholder="__('auth.password_placeholder')" icon="password" describedby="password-hint" />
            <p id="password-hint" class="mt-1.5 text-sm text-[#6E5B70]">{{ __('auth.password_hint') }}</p>
            <x-form.error id="password-error" :messages="$errors->get('password')" class="mt-1" />
        </div>

        <div>
            <x-form.label for="password_confirmation" :value="__('auth.password_confirm')" class="mb-1.5" />
            <x-auth.input id="password_confirmation" type="password" name="password_confirmation" required
                autocomplete="new-password" :placeholder="__('auth.password_placeholder')" icon="password" />
            <x-form.error id="password_confirmation-error" :messages="$errors->get('password_confirmation')" class="mt-1.5" />
        </div>

        <x-auth.terms />

        <x-auth.submit>{{ __('auth.create_account_button') }}</x-auth.submit>
    </form>

    <x-auth.divider />
    <x-auth.google-button :label="__('auth.sign_up_with_google')" />

    <x-auth.footer-link :prompt="__('auth.already_have_account')" :href="route('login')" :label="__('auth.login')" />
</x-guest-layout>
