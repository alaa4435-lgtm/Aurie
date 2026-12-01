{{-- "I agree to the Terms of Service and Privacy Policy" checkbox (required), with its error tied to it. --}}
@php($hasError = isset($errors) && $errors->has('terms'))

<div class="pt-1">
    <div class="flex items-start gap-3">
        <input id="terms" type="checkbox" name="terms" value="1" required @checked(old('terms'))
            @if ($hasError) aria-invalid="true" aria-describedby="terms-error" @endif
            class="mt-1 h-[18px] w-[18px] shrink-0 rounded border-[#9C8A9E] text-[#502D55] focus:ring-2 focus:ring-[#935073] focus:ring-offset-1">
        <p class="text-sm leading-6 text-[#6E5B70]">
            <label for="terms">{{ __('auth.terms_agreement') }}</label>
            <a href="{{ route('terms', ['from' => 'register']) }}" target="_blank" rel="noopener" class="font-medium text-[#502D55] underline underline-offset-2 hover:text-[#935073]">{{ __('auth.terms_of_service') }}</a>
            {{ __('auth.and') }}
            <a href="{{ route('privacy', ['from' => 'register']) }}" target="_blank" rel="noopener" class="font-medium text-[#502D55] underline underline-offset-2 hover:text-[#935073]">{{ __('auth.privacy_policy') }}</a>.
        </p>
    </div>

    <x-form.error id="terms-error" :messages="$errors->get('terms')" class="mt-1.5" />
</div>
