{{--
    A real on/off switch: the hidden 0 is sent when it is off.
    saved: the stored value, for the unsaved-changes warning (public/js/admin/unsaved-warning.js).
    Usage: <x-admin.switch name="ai_enabled" :checked="old('ai_enabled', $enabled)" :saved="$enabled" />
--}}
@props(['name', 'checked' => false, 'saved' => null])

<input type="hidden" name="{{ $name }}" value="0">
<input type="checkbox" role="switch" id="{{ $name }}" name="{{ $name }}" value="1" @checked($checked) @if ($saved !== null) data-saved="{{ $saved ? '1' : '0' }}" @endif aria-describedby="{{ $name }}-help"
       class="block h-6 w-11 cursor-pointer appearance-none rounded-full bg-[#ECE4DC] shadow-[inset_0_0_0_1px_#CDB9C7] transition-colors checked:bg-[#502D55] checked:shadow-none focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#935073]
              before:ms-0.5 before:mt-0.5 before:block before:h-5 before:w-5 before:rounded-full before:bg-white before:shadow before:transition-transform before:content-[''] checked:before:translate-x-5 rtl:checked:before:-translate-x-5">
