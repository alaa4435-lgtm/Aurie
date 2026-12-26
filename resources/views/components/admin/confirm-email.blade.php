{{--
    "Type sara@example.com to confirm" before an account is deleted. The server compares it again (UserManagementController::destroy);
    the script in layouts/admin says so at the field, without sending.
    Usage: <x-admin.confirm-email :user="$user" id="delete-user-email" :error="$errors->deleteUser->first('confirm_email')" />
--}}
@props(['user', 'id', 'error' => null])

<div {{ $attributes }}>
    <label for="{{ $id }}" class="block break-words text-xs font-medium leading-5 text-[#2B1730]">{!! strtr(e(__('admin.users.delete_type')), [':email' => '<bdi dir="ltr" class="font-semibold">'.e($user->email).'</bdi>']) !!}</label>
    <input id="{{ $id }}" name="confirm_email" type="text" inputmode="email" required autocomplete="off" autocapitalize="off" spellcheck="false" dir="ltr" data-confirm-email="{{ $user->email }}" data-mismatch="{{ __('admin.users.delete_mismatch') }}"
           @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
           @class(['mt-1.5 h-11 w-full rounded-lg border bg-white px-3 text-sm text-[#2B1730] focus:border-[#935073] focus:outline-none focus:ring-2 focus:ring-[#935073]/30', 'border-[#ECE4DC]' => ! $error, 'border-[#B91C1C]' => $error])>
    @if ($error)
        <p id="{{ $id }}-error" class="mt-1.5 text-xs font-medium text-[#B91C1C]">{{ $error }}</p>
    @endif
</div>
