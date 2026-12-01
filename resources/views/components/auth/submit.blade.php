{{-- Full-width primary action of an auth screen (plum, sentence case, visible keyboard focus). --}}
<button type="submit"
    {{ $attributes->merge(['class' => 'flex min-h-[48px] w-full items-center justify-center rounded-xl bg-[#502D55] px-5 text-[15px] font-semibold text-[#F8F4E9] shadow-lg shadow-[#502D55]/15 transition-colors hover:bg-[#3D2143] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#935073] disabled:cursor-not-allowed disabled:opacity-60']) }}>
    {{ $slot }}
</button>
