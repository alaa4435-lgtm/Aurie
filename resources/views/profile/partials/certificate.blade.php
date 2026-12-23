{{--
    One certificate on the profile: a small double-border card. The owner opens it (stretched link) and can pin it
    (Certificates tab); visitors see it without a link, since the certificate page is owner-only.
    $certificate, $compact (Overview), $isOwner, $pinnedCount from profile/show.
--}}
@php
    $canPin = $isOwner && ! $compact;
@endphp
<article @class([
    'relative h-full rounded-xl border border-[#502D55]/70 bg-white p-1',
    'transition hover:-translate-y-0.5 hover:shadow-md motion-reduce:transition-none motion-reduce:hover:translate-y-0' => $isOwner,
]) data-profile-certificate="{{ $certificate->code }}">
    <div class="flex h-full flex-col rounded-lg border-[0.5px] border-[#502D55]/50 px-4 py-3.5">
        <div class="flex items-start justify-between gap-3">
            <span class="text-base leading-tight text-[#502D55]" style="font-family: 'Pacifico', cursive;" dir="ltr" aria-hidden="true">Aurie</span>
            @if ($certificate->pinned && ! $compact)
                <span class="rounded bg-[#F6DBC0] px-1.5 py-0.5 text-[10px] font-semibold text-[#502D55]" data-pinned-badge>{{ __('profile.page.pinned_badge') }}</span>
            @endif
        </div>
        <h3 class="mt-2 font-medium text-[#2B1730]">
            @if ($isOwner)
                <a href="{{ route('certificates.show', $certificate) }}" class="transition-colors hover:text-[#502D55] after:absolute after:inset-0 after:rounded-xl focus-visible:rounded focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#502D55]">{{ $certificate->stageTitle() }}</a>
            @else
                {{ $certificate->stageTitle() }}
            @endif
        </h3>
        @if ($projectName = $certificate->projectName())
            <p class="mt-0.5 truncate text-xs text-[#6E5B70]">{{ $projectName }}</p>
        @endif
        <div class="mt-auto flex items-end justify-between gap-3 pt-3 text-[11px] text-[#6E5B70]">
            <span>{{ __('profile.page.issued', ['date' => $certificate->issuedOn()]) }}</span>
            <span dir="ltr">{{ $certificate->code }}</span>
        </div>
        @if ($canPin)
            <form method="POST" action="{{ route('certificates.pin', $certificate) }}" class="relative z-10 mt-3 border-t border-[#ECE4DC] pt-3">
                @csrf
                @method('PATCH')
                <button type="submit" @disabled(! $certificate->pinned && $pinnedCount >= \App\Models\Certificate::MAX_PINNED)
                        class="inline-flex h-8 items-center gap-1.5 rounded-lg border border-[#ECE4DC] bg-white px-2.5 text-xs font-medium text-[#502D55] transition-colors hover:bg-[#F8F4E9] disabled:cursor-not-allowed disabled:opacity-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#502D55]"
                        data-pin-toggle="{{ $certificate->pinned ? 'unpin' : 'pin' }}">
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="{{ $certificate->pinned ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 17v5"/><path d="M9 3h6l-1 7 4 3v2H6v-2l4-3z"/></svg>
                    {{ $certificate->pinned ? __('profile.page.unpin') : __('profile.page.pin') }}
                </button>
            </form>
        @endif
    </div>
</article>
