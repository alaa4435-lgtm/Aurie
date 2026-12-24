{{--
    Lesson code in the admin area: the learner's dark box, read only. The file name at the start, "Locked" at the end.
    Always left to right; coloured by public/js/guide/code-colors.js, plain text without JavaScript.
    Usage: <x-admin.locked-code file="index.html" language="html" :code="$code" data-locked-code />
--}}
@props(['file', 'language', 'code'])

<div {{ $attributes->merge(['class' => 'overflow-hidden rounded-lg bg-[#2A1630] text-left', 'dir' => 'ltr']) }}>
    <div class="flex h-8 items-center gap-2 border-b border-white/10 px-4">
        <span class="font-mono text-xs font-semibold text-[#F8F4E9]">{{ $file }}</span>
        <span class="ms-auto inline-flex items-center gap-1.5 text-xs text-[#F6DBC0]/80">
            <svg class="h-3 w-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            {{ __('admin.content.lessons.locked') }}
        </span>
    </div>
    <pre dir="ltr" class="overflow-x-auto px-4 py-3 text-[13px] leading-6 text-[#F3ECE4]"><code class="code-font" data-highlight="{{ $language }}">{{ $code }}</code></pre>
</div>
