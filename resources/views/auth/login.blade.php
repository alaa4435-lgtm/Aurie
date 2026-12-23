<x-guest-layout :title="__('auth.login')">
    <x-auth.heading :title="__('auth.login_into_app', ['app' => config('app.name', 'Aurie')])" />

    <x-auth.session-status class="mt-5" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="mt-8 space-y-5" novalidate>
        @csrf

        <div>
            <x-form.label for="email" :value="__('auth.email_address')" class="mb-1.5" />
            <x-auth.input id="email" type="email" name="email" :value="old('email')" required autofocus
                autocomplete="username" :placeholder="__('auth.example_email')" icon="email" />
            <x-form.error id="email-error" :messages="$errors->get('email')" class="mt-1.5" />
        </div>

        <div>
            <x-form.label for="password" :value="__('auth.password_label')" class="mb-1.5" />
            <x-auth.input id="password" type="password" name="password" required
                autocomplete="current-password" :placeholder="__('auth.password_placeholder')" icon="password" />
            <x-form.error id="password-error" :messages="$errors->get('password')" class="mt-1.5" />

            {{-- Under the password field, above Remember me; end-aligned so it follows the reading direction --}}
            @if (Route::has('password.request'))
                <div class="mt-1 text-end">
                    <a href="{{ route('password.request') }}" data-forgot-link
                        class="inline-flex min-h-[36px] items-center text-sm font-medium text-[#502D55] transition-colors hover:text-[#935073] focus-visible:rounded focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#935073]">
                        {{ __('auth.forgot_password') }}
                    </a>
                </div>
            @endif

            {{-- Right under "Forgot your password?" (same block, so no form gap between them) --}}
            <label for="remember" class="flex min-h-[36px] w-fit cursor-pointer items-center gap-3 text-[15px] text-[#2B1730]" data-remember>
                <input id="remember" type="checkbox" name="remember" value="1" @checked(old('remember'))
                    class="h-[18px] w-[18px] rounded border-[#9C8A9E] text-[#502D55] accent-[#502D55] focus:ring-2 focus:ring-[#935073] focus:ring-offset-1">
                {{ __('auth.remember_me') }}
            </label>
        </div>

        <x-auth.submit>{{ __('auth.sign_in') }}</x-auth.submit>
    </form>

    <x-auth.divider />
    <x-auth.google-button :label="__('auth.continue_with_google')" />

    <x-auth.footer-link :prompt="__('auth.dont_have_account')" :href="route('register')" :label="__('auth.sign_up_free')" />
</x-guest-layout>
