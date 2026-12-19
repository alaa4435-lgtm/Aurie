@extends('layouts.admin')

@section('title', __('admin.users.title'))

@section('content')
    <x-admin.page-header :title="__('admin.users.title')" :subtitle="__('admin.users.subtitle')" />

    <x-admin.filter-bar :action="route('admin.users.index')" :active="array_filter($filters) !== []">
        <x-admin.field for="q" :label="__('admin.users.search')" class="sm:col-span-2 lg:w-72">
            <x-admin.input id="q" name="q" type="search" :value="$filters['q'] ?? ''" :placeholder="__('admin.users.search_placeholder')" autocomplete="off" />
        </x-admin.field>

        <x-admin.field for="role" :label="__('admin.users.role')" class="lg:w-40">
            <x-admin.select id="role" name="role">
                <option value="">{{ __('admin.all') }}</option>
                @foreach (__('admin.users.roles') as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['role'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </x-admin.select>
        </x-admin.field>

        <x-admin.field for="status" :label="__('admin.users.status')" class="lg:w-40">
            <x-admin.select id="status" name="status">
                <option value="">{{ __('admin.all') }}</option>
                @foreach (__('admin.users.statuses') as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </x-admin.select>
        </x-admin.field>
    </x-admin.filter-bar>

    <p class="mb-3 text-sm text-[#6E5B70]" data-result-count>{{ trans_choice('admin.users.count', $users->total(), ['count' => $users->total()]) }}</p>

    <div class="overflow-x-auto rounded-2xl border border-[#ECE4DC] bg-white shadow-sm">
        <table class="w-full text-start text-sm" data-users-table>
            <thead class="border-b border-[#ECE4DC] bg-[#F8F4E9] text-xs font-semibold text-[#6E5B70]">
                <tr>
                    <th scope="col" class="px-5 py-3 text-start">{{ __('admin.users.name') }}</th>
                    <th scope="col" class="hidden sm:table-cell px-5 py-3 text-start">{{ __('admin.users.role') }}</th>
                    <th scope="col" class="px-5 py-3 text-start">{{ __('admin.users.status') }}</th>
                    <th scope="col" class="hidden md:table-cell px-5 py-3 text-end">{{ __('admin.users.projects') }}</th>
                    <th scope="col" class="hidden lg:table-cell px-5 py-3 text-start">{{ __('admin.users.joined') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#ECE4DC]">
                @forelse ($users as $user)
                    <tr class="relative transition-colors hover:bg-[#F8F4E9]/60" data-user-row="{{ $user->id }}">
                        <td class="px-5 py-3">
                            <div class="flex items-center gap-3">
                                <x-ui.avatar :user="$user" size="h-9 w-9" />
                                <div class="min-w-0">
                                    {{-- Stretched link: the whole row opens the user --}}
                                    <a href="{{ route('admin.users.show', $user) }}" class="font-semibold text-[#2B1730] transition-colors after:absolute after:inset-0 hover:text-[#935073] focus-visible:outline-none focus-visible:after:outline focus-visible:after:outline-2 focus-visible:after:-outline-offset-2 focus-visible:after:outline-[#935073]">{{ $user->name }}</a>
                                    <div class="truncate text-xs text-[#6E5B70]" dir="ltr">{{ $user->email }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="hidden px-5 py-3 sm:table-cell">
                            <x-admin.badge :tone="$user->isAdmin() ? 'plum' : 'ivory'">{{ __('admin.users.roles.'.$user->role) }}</x-admin.badge>
                        </td>
                        <td class="px-5 py-3">
                            <x-admin.badge :tone="$user->isSuspended() ? 'red' : 'green'">{{ __('admin.users.statuses.'.$user->status) }}</x-admin.badge>
                        </td>
                        <td class="hidden px-5 py-3 text-end tabular-nums md:table-cell text-[#2B1730]">{{ $user->projects_count }}</td>
                        <td class="hidden whitespace-nowrap px-5 py-3 text-[#6E5B70] lg:table-cell">{{ $user->created_at->translatedFormat('j M Y') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-5 py-12 text-center text-[#6E5B70]">{{ __('admin.users.empty') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $users->links('admin.pagination') }}
@endsection
