{{-- Line under an auth form: "Already have an account? Log in", "Back to log in", … --}}
@props(['href', 'label', 'prompt' => null])

<p {{ $attributes->merge(['class' => 'mt-8 text-center text-[15px] text-[#6E5B70]']) }}>
    @if ($prompt)
        {{ $prompt }}
    @endif
    <a href="{{ $href }}" class="inline-flex min-h-[44px] items-center font-semibold text-[#502D55] transition-colors hover:text-[#935073] focus-visible:rounded focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#935073]">{{ $label }}</a>
</p>
