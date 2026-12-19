@extends('layouts.admin')

@section('title', $message->first_name.' '.$message->last_name.' | '.__('admin.messages.title'))

@section('content')
    <x-admin.page-header :title="$message->first_name.' '.$message->last_name" :back="route('admin.messages.index')" :back-label="__('admin.messages.back')">
        <x-slot:actions>
            @if ($message->read_at === null)
                <form method="POST" action="{{ route('admin.messages.read', $message) }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="inline-flex min-h-[44px] items-center gap-2 rounded-lg border border-[#ECE4DC] bg-white px-4 text-sm font-semibold text-[#502D55] transition-colors hover:bg-[#F8F4E9] focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#935073]">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                        {{ __('admin.messages.mark_read') }}
                    </button>
                </form>
            @endif
            <button type="button" data-open-dialog="delete-message" class="inline-flex min-h-[44px] items-center gap-2 rounded-lg border border-[#B91C1C]/30 bg-white px-4 text-sm font-semibold text-[#B91C1C] transition-colors hover:bg-[#FEE2E2] focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#B91C1C]">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/></svg>
                {{ __('admin.delete') }}
            </button>
        </x-slot:actions>
    </x-admin.page-header>

    <article class="rounded-2xl border border-[#ECE4DC] bg-white p-5 shadow-sm sm:p-6" data-message>
        <dl class="grid gap-4 text-sm sm:grid-cols-3">
            <div>
                <dt class="text-[#6E5B70]">{{ __('admin.messages.from') }}</dt>
                <dd class="mt-1 break-all text-[#2B1730]" dir="ltr">{{ $message->email }}</dd>
            </div>
            <div>
                <dt class="text-[#6E5B70]">{{ __('admin.messages.received') }}</dt>
                <dd class="mt-1 text-[#2B1730]"><time datetime="{{ $message->created_at->toIso8601String() }}">{{ $message->created_at->translatedFormat('j M Y, H:i') }}</time></dd>
            </div>
            <div>
                <dt class="text-[#6E5B70]">{{ __('admin.users.status') }}</dt>
                <dd class="mt-1">
                    <x-admin.badge :tone="$message->read_at ? 'ivory' : 'peach'">{{ $message->read_at ? __('admin.messages.read') : __('admin.messages.unread') }}</x-admin.badge>
                </dd>
            </div>
        </dl>

        <h2 class="sr-only">{{ __('admin.messages.message') }}</h2>
        <p class="mt-6 whitespace-pre-line border-t border-[#ECE4DC] pt-6 text-[15px] leading-7 text-[#2B1730]" dir="auto">{{ $message->message }}</p>

        <div class="mt-6 flex flex-wrap items-center gap-x-6 gap-y-2 border-t border-[#ECE4DC] pt-5 text-sm">
            <a href="mailto:{{ $message->email }}" class="font-semibold text-[#502D55] transition-colors hover:text-[#935073] focus-visible:rounded focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#935073]">{{ __('admin.messages.reply') }}</a>
            @if ($message->user)
                <a href="{{ route('admin.users.show', $message->user) }}" class="font-semibold text-[#502D55] transition-colors hover:text-[#935073] focus-visible:rounded focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#935073]">{{ __('admin.messages.learner_account') }}: {{ $message->user->name }}</a>
            @endif
        </div>
    </article>

    <x-admin.confirm id="delete-message" :action="route('admin.messages.destroy', $message)" method="DELETE"
                     :title="__('admin.messages.delete_title')" :confirm="__('admin.delete')" danger>
        {{ __('admin.messages.delete_text', ['name' => $message->first_name]) }}
    </x-admin.confirm>
@endsection
