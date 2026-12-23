{{-- One line of the activity log. $log: ActivityLog with its user; $accountNames: email => name of the accounts admins acted on --}}
@php
    $action = \App\ActivityAction::tryFrom($log->action);
    $isAccountAction = in_array($action, \App\ActivityAction::accountActions(), true);
    $details = $isAccountAction ? null : $log->details();
    $name = $log->user
        ? '<a href="'.e(route('admin.users.show', $log->user)).'" class="font-medium text-[#2B1730] transition-colors hover:text-[#935073] focus-visible:rounded focus-visible:outline focus-visible:outline-2 focus-visible:-outline-offset-1 focus-visible:outline-[#502D55]"><bdi>'.e($log->user->name).'</bdi></a>'
        : '<span class="font-medium">'.e(__('admin.deleted_user')).'</span>';
    // Who the action was on: the account (a link) while it exists, else the email kept in the description
    $target = $log->subjectUser
        ? '<a href="'.e(route('admin.users.show', $log->subjectUser)).'" class="font-medium text-[#2B1730] transition-colors hover:text-[#935073] focus-visible:rounded focus-visible:outline focus-visible:outline-2 focus-visible:-outline-offset-1 focus-visible:outline-[#502D55]" data-log-subject><bdi>'.e($log->subjectUser->name).'</bdi></a>'
        : '<bdi class="font-medium text-[#2B1730]">'.e($accountNames[$log->description] ?? $log->description ?? __('admin.deleted_user')).'</bdi>';
    // An action the app does not know shows its raw key
    $sentence = strtr(e($action?->sentence() ?? ':user '.$log->action), [':user' => $name, ':target' => $target]);
@endphp
<li class="relative flex min-h-[44px] flex-wrap items-center gap-x-3 px-4 py-2 transition-colors hover:bg-[#F8F4E9]/60 sm:px-5" data-log-row="{{ $log->action }}" data-log-id="{{ $log->id }}">
    <x-admin.activity-icon :action="$action" />

    <p class="min-w-0 flex-1 break-words text-sm leading-5 text-[#2B1730] sm:truncate">{!! $sentence !!}@if ($details)<span class="text-[#6E5B70]" title="{{ $details }}"> · <bdi>{{ $details }}</bdi></span>@endif</p>

    {{-- Seen once it has the keyboard focus, or while the details are open --}}
    <button type="button" aria-expanded="false" aria-controls="log-{{ $log->id }}" data-log-toggle
            class="sr-only rounded-md text-xs font-semibold text-[#502D55] transition-colors hover:text-[#935073] focus:not-sr-only focus:outline-none focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#502D55] aria-expanded:not-sr-only">{{ __('admin.activity.details') }}</button>

    <x-admin.time-tip class="shrink-0 cursor-default text-xs tabular-nums text-[#6E5B70]" :time="$log->created_at" :tip="$log->ip_address ? __('admin.activity.ip').': '.$log->ip_address : null" data-log-time>{{ $log->created_at->format('H:i') }}</x-admin.time-tip>

    <dl id="log-{{ $log->id }}" class="hidden w-full flex-wrap gap-x-6 gap-y-1 pb-1 ps-10 pt-1 text-xs text-[#6E5B70]" data-log-details>
        <div class="flex gap-1.5"><dt>{{ __('admin.activity.when') }}:</dt><dd class="text-[#2B1730]">{{ $log->created_at->translatedFormat('j M Y, H:i:s') }}</dd></div>
        @if ($log->ip_address)
            <div class="flex gap-1.5"><dt>{{ __('admin.activity.ip') }}:</dt><dd class="text-[#2B1730]" dir="ltr">{{ $log->ip_address }}</dd></div>
        @endif
    </dl>
</li>
