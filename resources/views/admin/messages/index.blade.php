@extends('layouts.admin')

@section('title', __('admin.messages.title'))

@section('content')
    <x-admin.page-header :title="__('admin.messages.title')" :subtitle="__('admin.messages.subtitle')" />

    @if ($messages->isEmpty())
        <div class="rounded-2xl border border-dashed border-[#ECE4DC] bg-white px-6 py-16 text-center text-sm text-[#6E5B70]">{{ __('admin.messages.empty') }}</div>
    @else
        <ul class="space-y-3" data-messages-list>
            @foreach ($messages as $message)
                @php $unread = $message->read_at === null; @endphp
                {{-- Clickable card: one stretched link --}}
                <li @class([
                    'relative rounded-2xl border bg-white px-5 py-4 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md',
                    'border-[#935073]/40' => $unread,
                    'border-[#ECE4DC]' => ! $unread,
                ]) data-message-row="{{ $message->id }}" data-unread="{{ $unread ? '1' : '0' }}">
                    <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1">
                        <div class="flex min-w-0 items-center gap-2">
                            @if ($unread)
                                <span class="h-2 w-2 shrink-0 rounded-full bg-[#935073]" aria-hidden="true"></span>
                            @endif
                            <a href="{{ route('admin.messages.show', $message) }}" @class([
                                'truncate text-[#2B1730] transition-colors after:absolute after:inset-0 after:rounded-2xl hover:text-[#935073] focus-visible:outline-none focus-visible:after:outline focus-visible:after:outline-2 focus-visible:after:outline-[#935073]',
                                'font-bold' => $unread,
                                'font-semibold' => ! $unread,
                            ])>{{ $message->first_name }} {{ $message->last_name }}</a>
                            <span class="truncate text-xs text-[#6E5B70]" dir="ltr">{{ $message->email }}</span>
                        </div>
                        <div class="flex items-center gap-3">
                            <x-admin.badge :tone="$unread ? 'peach' : 'ivory'">{{ $unread ? __('admin.messages.unread') : __('admin.messages.read') }}</x-admin.badge>
                            <time datetime="{{ $message->created_at->toIso8601String() }}" class="whitespace-nowrap text-xs text-[#6E5B70]">{{ $message->created_at->translatedFormat('j M Y, H:i') }}</time>
                        </div>
                    </div>
                    <p class="mt-2 line-clamp-2 text-sm text-[#6E5B70]">{{ $message->message }}</p>
                </li>
            @endforeach
        </ul>

        {{ $messages->links('admin.pagination') }}
    @endif
@endsection
