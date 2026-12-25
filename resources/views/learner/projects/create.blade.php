@extends('layouts.project')

@section('title', __('project.create_title'))
@section('back', route('projects.index'))

@section('header_end')
    <span id="step-label"
          data-step1="{{ __('project.step', ['current' => 1, 'total' => 2]) }}"
          data-step2="{{ __('project.step', ['current' => 2, 'total' => 2]) }}"
          class="text-xs font-semibold text-[#6E5B70]">
        {{ __('project.step', ['current' => 1, 'total' => 2]) }}
    </span>
@endsection

@section('content')
<div class="mx-auto max-w-4xl px-6 py-16 text-center">
    <h1 class="font-serif text-4xl text-[#2B1730] md:text-5xl">{{ __('project.create_heading') }}</h1>
    <p class="mx-auto mt-5 max-w-md text-[15px] leading-relaxed text-[#6E5B70]">{{ __('project.create_subtitle') }}</p>

    {{--
        Template cards. The whole card is one big target: the "Choose" button is stretched over it
        (after:absolute after:inset-0), so the markup stays valid (no headings inside a button).
    --}}
    <div class="mx-auto mt-14 grid max-w-[820px] gap-6 text-start md:grid-cols-2">
        @foreach ($templates as $template)
            @php
                $tplName = __('catalog.templates.' . $template->slug . '.name');
                $isLanding = $template->slug === 'landing-page';
            @endphp
            <article class="group relative flex flex-col rounded-3xl border border-[#ECE4DC] bg-white p-7 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-[#935073]/40 hover:shadow-lg focus-within:border-[#935073] focus-within:ring-2 focus-within:ring-[#935073]/30 motion-reduce:transition-none motion-reduce:hover:translate-y-0"
                data-template-card="{{ $template->slug }}">
                <div class="flex items-start justify-between gap-4">
                    <span @class([
                        'flex h-14 w-14 items-center justify-center rounded-2xl',
                        'bg-[#F6DBC0] text-[#935073]' => $isLanding,
                        'bg-[#502D55]/10 text-[#502D55]' => ! $isLanding,
                    ]) aria-hidden="true">
                        @if ($isLanding)
                            <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M4.5 16.5c-1.5 1.26-2 5-2 5s3.74-.5 5-2c.71-.84.7-2.13-.09-2.91a2.18 2.18 0 0 0-2.91-.09z"/>
                                <path d="m12 15-3-3a22 22 0 0 1 2-3.95A12.88 12.88 0 0 1 22 2c0 2.72-.78 7.5-6 11a22.35 22.35 0 0 1-4 2z"/>
                                <path d="M9 12H4s.55-3.03 2-4c1.62-1.08 5 0 5 0"/><path d="M12 15v5s3.03-.55 4-2c1.08-1.62 0-5 0-5"/>
                            </svg>
                        @else
                            <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="8" r="4"/><path d="M4 21v-1a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v1"/>
                            </svg>
                        @endif
                    </span>

                    <ul class="flex flex-wrap justify-end gap-2 text-xs font-medium">
                        <li class="rounded-full bg-[#F8F4E9] px-3 py-1 text-[#502D55]">{{ trans_choice('project.stages_count', $template->stages_count) }}</li>
                        <li class="rounded-full bg-[#F8F4E9] px-3 py-1 text-[#502D55]">{{ __('catalog.templates.' . $template->slug . '.level') }}</li>
                    </ul>
                </div>

                <h2 class="mt-6 font-serif text-2xl text-[#2B1730]">{{ $tplName }}</h2>
                <p class="mt-2 flex-1 text-[15px] leading-7 text-[#6E5B70]">
                    {{ __('catalog.templates.' . $template->slug . '.description') }}
                </p>

                <button type="button"
                        class="select-btn mt-7 inline-flex min-h-[44px] items-center justify-center rounded-xl bg-[#F8F4E9] px-4 text-sm font-semibold text-[#502D55] transition-colors after:absolute after:inset-0 after:rounded-3xl after:content-[''] group-hover:bg-[#502D55] group-hover:text-[#F8F4E9] focus:outline-none"
                        data-template-id="{{ $template->id }}"
                        data-template-name="{{ $tplName }}"
                        data-default-title="{{ __('project.default_title', ['template' => $tplName]) }}"
                        aria-label="{{ __('project.choose_template', ['template' => $tplName]) }}">
                    {{ __('project.select_project') }}
                </button>
            </article>
        @endforeach
    </div>

    <p class="mt-16 text-sm italic text-[#6E5B70]">
        “{{ __('project.quote') }}” — {{ __('project.quote_author') }}
    </p>
</div>

{{-- Step 2: name the project --}}
<dialog id="name-dialog" aria-labelledby="name-dialog-title" class="w-full max-w-md rounded-3xl p-0 shadow-xl backdrop:bg-[#2B1730]/50">
    <form method="POST" action="{{ route('projects.store') }}" class="space-y-5 p-8 text-start">
        @csrf
        <input type="hidden" name="template_id" id="template-id" value="{{ old('template_id') }}">

        <div>
            <h2 id="name-dialog-title" class="font-serif text-2xl text-[#2B1730]">{{ __('project.name_title') }}</h2>
            <p class="mt-1 text-sm text-[#6E5B70]">
                {{ __('project.name_hint') }} <span id="chosen-template" class="font-semibold text-[#502D55]"></span>
            </p>
        </div>

        <div>
            <label for="title-input" class="mb-1.5 block text-sm font-semibold text-[#2B1730]">{{ __('project.name_label') }}</label>
            <input id="title-input" name="title" type="text" maxlength="255" value="{{ old('title') }}"
                   @error('title') aria-invalid="true" aria-describedby="title-error" @enderror
                   class="min-h-[44px] w-full rounded-xl border border-[#9C8A9E] px-4 text-[15px] text-[#2B1730] focus:border-[#935073] focus:outline-none focus:ring-2 focus:ring-[#935073]/30">
            @error('title') <p id="title-error" class="mt-1.5 text-sm text-[#B91C1C]">{{ $message }}</p> @enderror
            @error('template_id') <p class="mt-1.5 text-sm text-[#B91C1C]" role="alert">{{ $message }}</p> @enderror
        </div>

        {{-- Optional: the language the website is written in (one language per site). English unless the learner picks Arabic --}}
        <fieldset>
            <legend class="mb-1.5 block text-sm font-semibold text-[#2B1730]">{{ __('project.site_language_label') }}</legend>
            <div class="grid grid-cols-2 gap-2">
                @foreach (\App\Support\SiteLanguage::ALL as $language)
                    <label class="cursor-pointer">
                        <input type="radio" name="site_language" value="{{ $language }}" class="peer sr-only"
                               @checked(old('site_language', \App\Support\SiteLanguage::ENGLISH) === $language)>
                        <span class="flex min-h-[44px] items-center justify-center rounded-lg border border-[#9C8A9E] bg-white px-3 text-sm font-medium text-[#502D55] transition-colors hover:border-[#502D55] hover:bg-[#F8F4E9] peer-checked:border-[#502D55] peer-checked:bg-[#502D55] peer-checked:font-semibold peer-checked:text-[#F8F4E9] peer-checked:hover:bg-[#3D2143] peer-focus-visible:outline peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-[#935073]">{{ __('project.site_language_'.$language) }}</span>
                    </label>
                @endforeach
            </div>
            <p class="mt-1.5 text-xs text-[#6E5B70]">{{ __('project.site_language_hint') }}</p>
            @error('site_language') <p class="mt-1.5 text-sm text-[#B91C1C]" role="alert">{{ $message }}</p> @enderror
        </fieldset>

        <div class="flex justify-end gap-3 pt-2">
            <button type="button" id="cancel-btn" class="min-h-[44px] rounded-xl px-5 text-sm font-medium text-[#6E5B70] hover:bg-[#F8F4E9] hover:text-[#502D55]">
                {{ __('project.cancel') }}
            </button>
            <button type="submit" class="min-h-[44px] rounded-xl bg-[#502D55] px-5 text-sm font-semibold text-[#F8F4E9] hover:bg-[#3D2143] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#935073]">
                {{ __('project.create_project') }}
            </button>
        </div>
    </form>
</dialog>

<script>
    (function () {
        const dialog = document.getElementById('name-dialog');
        const templateInput = document.getElementById('template-id');
        const titleInput = document.getElementById('title-input');
        const chosen = document.getElementById('chosen-template');
        const stepLabel = document.getElementById('step-label');

        function setStep(n) { stepLabel.textContent = stepLabel.dataset['step' + n]; }

        document.querySelectorAll('.select-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                templateInput.value = btn.dataset.templateId;
                chosen.textContent = btn.dataset.templateName;
                // Use this template's default name, unless the learner typed their own
                const typedOwnName = titleInput.value.trim() !== '' && titleInput.value !== titleInput.dataset.lastDefault;
                if (!typedOwnName) { titleInput.value = btn.dataset.defaultTitle; }
                titleInput.dataset.lastDefault = btn.dataset.defaultTitle;
                setStep(2);
                dialog.showModal();
                titleInput.focus();
                titleInput.select();
            });
        });

        document.getElementById('cancel-btn').addEventListener('click', function () { dialog.close(); });
        dialog.addEventListener('close', function () { setStep(1); });

        // إعادة فتح النافذة إذا فشل التحقق في الخادم
        @if ($errors->has('title') || $errors->has('template_id'))
            const preset = @json(old('template_id'));
            const btn = document.querySelector('[data-template-id="' + preset + '"]');
            if (btn) { btn.click(); }
        @endif
    })();
</script>
@endsection