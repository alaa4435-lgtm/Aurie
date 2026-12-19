@extends('layouts.admin')

@section('title', $user->name.' | '.__('admin.users.title'))

@section('content')
    <x-admin.page-header :title="$user->name" :back="route('admin.users.index')" :back-label="__('admin.users.back')">
        <x-slot:actions>
            @can('suspend', $user)
                <button type="button" data-open-dialog="suspend-user" class="inline-flex min-h-[44px] items-center gap-2 rounded-lg border border-[#ECE4DC] bg-white px-4 text-sm font-semibold text-[#502D55] transition-colors hover:bg-[#F8F4E9] focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#935073]">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="10" y1="15" x2="10" y2="9"/><line x1="14" y1="15" x2="14" y2="9"/></svg>
                    {{ __('admin.users.suspend') }}
                </button>
            @endcan
            @can('reactivate', $user)
                <button type="button" data-open-dialog="reactivate-user" class="inline-flex min-h-[44px] items-center gap-2 rounded-lg bg-[#502D55] px-4 text-sm font-semibold text-white transition-colors hover:bg-[#3F2244] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#935073]">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                    {{ __('admin.users.reactivate') }}
                </button>
            @endcan
            @can('delete', $user)
                <button type="button" data-open-dialog="delete-user" class="inline-flex min-h-[44px] items-center gap-2 rounded-lg border border-[#B91C1C]/30 bg-white px-4 text-sm font-semibold text-[#B91C1C] transition-colors hover:bg-[#FEE2E2] focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#B91C1C]">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>
                    {{ __('admin.users.delete') }}
                </button>
            @endcan
        </x-slot:actions>
    </x-admin.page-header>

    <div class="grid gap-6 xl:grid-cols-3">
        {{-- Account --}}
        <section aria-labelledby="account-heading" class="rounded-2xl border border-[#ECE4DC] bg-white p-5 shadow-sm sm:p-6">
            <div class="flex items-center gap-4">
                <x-ui.avatar :user="$user" size="h-14 w-14" text="text-lg" />
                <div class="min-w-0">
                    <h2 id="account-heading" class="font-serif text-xl text-[#2B1730]">{{ __('admin.users.details') }}</h2>
                    <p class="truncate text-sm text-[#6E5B70]" dir="ltr">{{ $user->email }}</p>
                </div>
            </div>

            <div class="mt-4 flex flex-wrap gap-2">
                <x-admin.badge :tone="$user->isAdmin() ? 'plum' : 'ivory'">{{ __('admin.users.roles.'.$user->role) }}</x-admin.badge>
                <x-admin.badge :tone="$user->isSuspended() ? 'red' : 'green'" data-user-status>{{ __('admin.users.statuses.'.$user->status) }}</x-admin.badge>
            </div>

            <dl class="mt-5 space-y-3 text-sm">
                <div class="flex justify-between gap-4">
                    <dt class="text-[#6E5B70]">{{ __('admin.users.joined') }}</dt>
                    <dd class="text-[#2B1730]">{{ $user->created_at->translatedFormat('j M Y') }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-[#6E5B70]">{{ __('admin.users.last_login') }}</dt>
                    <dd class="text-[#2B1730]">{{ $lastLogin ? \Illuminate\Support\Carbon::parse($lastLogin)->translatedFormat('j M Y, H:i') : __('admin.users.never') }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-[#6E5B70]">{{ __('admin.users.email_verified') }}</dt>
                    <dd class="text-[#2B1730]">{{ $user->email_verified_at?->translatedFormat('j M Y') ?? __('admin.users.not_verified') }}</dd>
                </div>
                @if ($user->google_id)
                    <div class="flex justify-between gap-4">
                        <dt class="text-[#6E5B70]">{{ __('admin.users.google') }}</dt>
                        <dd class="text-[#166534]">✓</dd>
                    </div>
                @endif
            </dl>

            @cannot('delete', $user)
                <p class="mt-5 rounded-lg bg-[#F8F4E9] px-3 py-2.5 text-xs leading-5 text-[#6E5B70]" data-protected-note>{{ __('admin.users.protected') }}</p>
            @endcannot
        </section>

        {{-- Projects --}}
        <section aria-labelledby="projects-heading" class="rounded-2xl border border-[#ECE4DC] bg-white p-5 shadow-sm sm:p-6 xl:col-span-2">
            <h2 id="projects-heading" class="font-serif text-xl text-[#2B1730]">{{ __('admin.users.their_projects') }}</h2>

            @if ($user->projects->isEmpty())
                <p class="mt-4 text-sm text-[#6E5B70]">{{ __('admin.users.no_projects') }}</p>
            @else
                <ul class="mt-4 divide-y divide-[#ECE4DC]">
                    @foreach ($user->projects as $project)
                        <li class="flex flex-wrap items-center justify-between gap-3 py-3" data-project-row>
                            <div class="min-w-0">
                                <div class="font-semibold text-[#2B1730]">{{ $project->title }}</div>
                                <div class="text-xs text-[#6E5B70]">
                                    {{ __('catalog.templates.'.$project->template->slug.'.name') }} · {{ $project->created_at->translatedFormat('j M Y') }}
                                </div>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                @if ($project->deployment?->isPublished())
                                    <a href="{{ $project->deployment->url() }}" target="_blank" rel="noopener" class="text-sm font-semibold text-[#502D55] transition-colors hover:text-[#935073] focus-visible:rounded focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#935073]">
                                        <x-admin.badge tone="peach">{{ __('admin.users.deployed') }}</x-admin.badge>
                                    </a>
                                @endif
                                <x-admin.badge :tone="$project->status === 'completed' ? 'green' : 'ivory'">{{ __('admin.users.project_statuses.'.$project->status) }}</x-admin.badge>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- Recent activity --}}
        <section aria-labelledby="activity-heading" class="rounded-2xl border border-[#ECE4DC] bg-white p-5 shadow-sm sm:p-6 xl:col-span-3">
            <div class="flex flex-wrap items-baseline justify-between gap-3">
                <h2 id="activity-heading" class="font-serif text-xl text-[#2B1730]">{{ __('admin.users.recent_activity') }}</h2>
                <a href="{{ route('admin.activity.index', ['user' => $user->email]) }}" class="text-sm font-semibold text-[#502D55] transition-colors hover:text-[#935073] focus-visible:rounded focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#935073]">{{ __('admin.users.all_activity') }}</a>
            </div>

            @if ($activity->isEmpty())
                <p class="mt-4 text-sm text-[#6E5B70]">{{ __('admin.users.no_activity') }}</p>
            @else
                <ul class="mt-4 divide-y divide-[#ECE4DC] text-sm">
                    @foreach ($activity as $log)
                        <li class="flex flex-wrap items-center justify-between gap-2 py-2.5">
                            <span class="text-[#2B1730]">
                                {{ \App\ActivityAction::tryFrom($log->action)?->label() ?? $log->action }}
                                @if ($log->user_id !== $user->id)
                                    {{-- An admin's action on this account --}}
                                    <span class="text-[#6E5B70]" data-by-admin>· {{ __('admin.users.by', ['name' => $log->user?->name ?? __('admin.deleted_user')]) }}</span>
                                @elseif ($log->details())
                                    <span class="text-[#6E5B70]">· {{ $log->details() }}</span>
                                @endif
                            </span>
                            <time datetime="{{ $log->created_at->toIso8601String() }}" class="whitespace-nowrap text-xs text-[#6E5B70]">{{ $log->created_at->translatedFormat('j M Y, H:i') }}</time>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>

    @can('suspend', $user)
        <x-admin.confirm id="suspend-user" :action="route('admin.users.suspend', $user)" method="PATCH"
                         :title="__('admin.users.suspend_title', ['name' => $user->name])" :confirm="__('admin.users.suspend')" danger>
            {{ __('admin.users.suspend_text') }}
        </x-admin.confirm>
    @endcan
    @can('reactivate', $user)
        <x-admin.confirm id="reactivate-user" :action="route('admin.users.reactivate', $user)" method="PATCH"
                         :title="__('admin.users.reactivate_title', ['name' => $user->name])" :confirm="__('admin.users.reactivate')">
            {{ __('admin.users.reactivate_text') }}
        </x-admin.confirm>
    @endcan
    @can('delete', $user)
        <x-admin.confirm id="delete-user" :action="route('admin.users.destroy', $user)" method="DELETE"
                         :title="__('admin.users.delete_title', ['name' => $user->name])" :confirm="__('admin.users.delete')" danger>
            {{ __('admin.users.delete_text') }}
        </x-admin.confirm>
    @endcan
@endsection
