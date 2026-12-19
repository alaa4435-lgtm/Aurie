{{--
    A small status label in the admin tables.
    Tones: plum (admin), ivory (learner, read), green (active), red (suspended), peach (unread, deployed).
    Usage: <x-admin.badge tone="green">{{ __('admin.users.statuses.active') }}</x-admin.badge>
--}}
@props(['tone' => 'ivory'])

<span {{ $attributes->merge(['class' => 'inline-flex items-center whitespace-nowrap rounded-md px-2 py-1 text-[11px] font-bold uppercase tracking-wider rtl:tracking-normal '.match ($tone) {
    'plum' => 'bg-[#502D55] text-white',
    'green' => 'bg-[#DCFCE7] text-[#166534]',
    'red' => 'bg-[#FEE2E2] text-[#B91C1C]',
    'peach' => 'bg-[#F6DBC0] text-[#502D55]',
    default => 'bg-[#F8F4E9] text-[#6E5B70]',
}]) }}>{{ $slot }}</span>
