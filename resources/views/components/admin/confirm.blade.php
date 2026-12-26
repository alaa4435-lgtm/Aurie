{{--
    A confirm dialog for a destructive or account-changing admin action (no browser confirm()).
    Open it with any button that has data-open-dialog="<id>" (script in layouts/admin).
    Usage:
      <x-admin.confirm id="suspend-user" :action="route('admin.users.suspend', $user)" method="PATCH"
                       :title="__('admin.users.suspend_title', ['name' => $user->name])" :confirm="__('admin.users.suspend')" danger>
          {{ __('admin.users.suspend_text') }}
      </x-admin.confirm>
    fields: a slot for inputs under the text; open: shown at once (after a refused answer).
--}}
@props(['id', 'action', 'method' => 'POST', 'title', 'confirm', 'danger' => false, 'fields' => null, 'open' => false])

<dialog id="{{ $id }}" aria-labelledby="{{ $id }}-title"
        class="w-[calc(100%-2rem)] max-w-md rounded-2xl border border-[#ECE4DC] bg-white p-0 text-start shadow-xl backdrop:bg-[#2B1730]/50"
        data-confirm-dialog @if ($open) data-open-now @endif>
    <form method="POST" action="{{ $action }}" class="p-6 sm:p-8">
        @csrf
        @unless (strtoupper($method) === 'POST')
            @method($method)
        @endunless

        <h2 id="{{ $id }}-title" class="font-serif text-2xl text-[#2B1730]">{{ $title }}</h2>
        <p class="mt-2 text-sm leading-6 text-[#6E5B70]">{{ $slot }}</p>
        {{ $fields }}

        <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <button type="button" data-close-dialog
                    class="min-h-[44px] rounded-lg border border-[#ECE4DC] bg-white px-5 text-sm font-semibold text-[#502D55] transition-colors hover:bg-[#F8F4E9] focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#935073]">
                {{ __('admin.cancel') }}
            </button>
            <button type="submit" @class([
                'min-h-[44px] rounded-lg px-5 text-sm font-semibold text-white transition-colors focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2',
                'bg-[#B91C1C] hover:bg-[#991B1B] focus-visible:outline-[#B91C1C]' => $danger,
                'bg-[#502D55] hover:bg-[#3F2244] focus-visible:outline-[#935073]' => ! $danger,
            ])>
                {{ $confirm }}
            </button>
        </div>
    </form>
</dialog>
