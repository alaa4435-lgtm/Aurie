@extends('layouts.admin')

@section('title', __('admin.activity.title'))

@section('content')
    <x-admin.page-header :title="__('admin.activity.title')" :subtitle="__('admin.activity.subtitle')" />

    <x-admin.filter-bar :action="route('admin.activity.index')" :active="array_filter($filters) !== []">
        <x-admin.field for="user" :label="__('admin.activity.user')" class="sm:col-span-2 lg:w-60">
            <x-admin.input id="user" name="user" type="search" :value="$filters['user'] ?? ''" :placeholder="__('admin.activity.user_placeholder')" autocomplete="off" />
        </x-admin.field>

        <x-admin.field for="action" :label="__('admin.activity.action')" class="sm:col-span-2 lg:w-56">
            <x-admin.select id="action" name="action">
                <option value="">{{ __('admin.all') }}</option>
                @foreach ($actions as $action)
                    <option value="{{ $action->value }}" @selected(($filters['action'] ?? '') === $action->value)>{{ $action->label() }}</option>
                @endforeach
            </x-admin.select>
        </x-admin.field>

        <x-admin.field for="from" :label="__('admin.activity.from')" class="lg:w-44">
            <x-admin.input id="from" name="from" type="date" :value="$filters['from'] ?? ''" />
        </x-admin.field>

        <x-admin.field for="to" :label="__('admin.activity.to')" class="lg:w-44">
            <x-admin.input id="to" name="to" type="date" :value="$filters['to'] ?? ''" />
        </x-admin.field>
    </x-admin.filter-bar>

    <div class="overflow-x-auto rounded-2xl border border-[#ECE4DC] bg-white shadow-sm">
        <table class="w-full min-w-[600px] lg:min-w-0 text-sm" data-activity-table>
            <thead class="border-b border-[#ECE4DC] bg-[#F8F4E9] text-xs font-semibold text-[#6E5B70]">
                <tr>
                    <th scope="col" class="px-5 py-3 text-start">{{ __('admin.activity.when') }}</th>
                    <th scope="col" class="px-5 py-3 text-start">{{ __('admin.activity.user') }}</th>
                    <th scope="col" class="px-5 py-3 text-start">{{ __('admin.activity.action') }}</th>
                    <th scope="col" class="px-5 py-3 text-start">{{ __('admin.activity.details') }}</th>
                    <th scope="col" class="hidden px-5 py-3 text-start lg:table-cell">{{ __('admin.activity.ip') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#ECE4DC]">
                @forelse ($logs as $log)
                    @php $action = \App\ActivityAction::tryFrom($log->action); @endphp
                    <tr data-log-row="{{ $log->action }}">
                        <td class="whitespace-nowrap px-5 py-3 text-[#6E5B70]">
                            <time datetime="{{ $log->created_at->toIso8601String() }}">{{ $log->created_at->translatedFormat('j M Y, H:i') }}</time>
                        </td>
                        <td class="px-5 py-3">
                            @if ($log->user)
                                <a href="{{ route('admin.users.show', $log->user) }}" class="font-semibold text-[#502D55] transition-colors hover:text-[#935073] focus-visible:rounded focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#935073]">{{ $log->user->name }}</a>
                            @else
                                <span class="text-[#6E5B70]">{{ __('admin.deleted_user') }}</span>
                            @endif
                        </td>
                        <td class="px-5 py-3">
                            <x-admin.badge :tone="$action?->isAdminAction() ? 'peach' : 'ivory'">{{ $action?->label() ?? $log->action }}</x-admin.badge>
                        </td>
                        @php $details = $log->details(); @endphp
                        <td class="max-w-xs truncate px-5 py-3 text-[#2B1730]" title="{{ $details }}">{{ $details ?? '—' }}</td>
                        <td class="hidden whitespace-nowrap px-5 py-3 font-mono lg:table-cell text-xs text-[#6E5B70]" dir="ltr">{{ $log->ip_address ?? '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-5 py-12 text-center text-[#6E5B70]">{{ __('admin.activity.empty') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $logs->links('admin.pagination') }}
@endsection
