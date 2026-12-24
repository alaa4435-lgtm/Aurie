{{--
    Signed-in user's avatar with a dropdown (dashboard, projects, profile, log out).
    Usage: <x-layout.user-menu />  (on a dark top bar: <x-layout.user-menu dark />, a light ring keeps the avatar visible)
--}}

@props(['dark' => false])

@auth
    @php $user = auth()->user(); @endphp

    <details {{ $attributes->merge(['class' => 'relative']) }}>
        <summary
            aria-label="{{ $user->name }}"
            @class(['flex cursor-pointer list-none items-center rounded-full [&::-webkit-details-marker]:hidden', 'ring-2 ring-[#F8F4E9]/40' => $dark])
        >
            <x-ui.avatar :user="$user" size="h-9 w-9" />
        </summary>

        <div class="absolute end-0 z-20 mt-2 w-56 rounded-2xl border border-[#ECE4DC] bg-white p-2 text-sm text-[#6E5B70] shadow-lg">
            <div class="truncate px-3 py-2 text-xs text-[#6E5B70]">{{ $user->email }}</div>
            <a href="{{ $user->dashboardUrl() }}" class="block rounded-xl px-3 py-2 hover:bg-[#F8F4E9]">{{ __('nav.dashboard') }}</a>
            @if ($user->isLearner())
                <a href="{{ route('projects.index') }}" class="block rounded-xl px-3 py-2 hover:bg-[#F8F4E9]">{{ __('nav.projects') }}</a>
            @endif
            {{-- Learners open Edit profile from their profile page; admins have no profile page --}}
            @if ($user->isLearner())
                <a href="{{ $user->profileUrl() }}" class="block rounded-xl px-3 py-2 hover:bg-[#F8F4E9]" data-menu-profile>{{ __('nav.profile') }}</a>
            @else
                <a href="{{ route('profile.edit') }}" class="block rounded-xl px-3 py-2 hover:bg-[#F8F4E9]">{{ __('nav.edit_profile') }}</a>
            @endif
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="w-full rounded-xl px-3 py-2 text-start text-red-600 hover:bg-red-50">{{ __('nav.logout') }}</button>
            </form>
        </div>
    </details>
@endauth
