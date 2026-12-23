
@extends('layouts.project')

@section('title', __('profile.title'))
@section('back', $user->dashboardUrl())

@section('content')
@php
    $input = 'w-full rounded-xl border border-[#ECE4DC] bg-white px-4 py-2.5 text-sm text-ink focus:border-deep focus:outline-none focus:ring-2 focus:ring-deep/20';
    $label = 'mb-1.5 block text-sm font-medium text-ink';
    // Latin-only fields (username, email, password): typed left to right, but in Arabic the text sits at the right like the other fields
    $latin = $input.' rtl:text-end';
    $card = 'rounded-3xl border border-[#ECE4DC] bg-white p-8 shadow-sm';
    $primary = 'rounded-xl bg-deep px-6 py-2.5 text-sm font-semibold text-white hover:bg-deep/90';
    $mustVerify = $user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail();
@endphp

<div class="mx-auto max-w-3xl px-6 py-12">
    <div class="flex flex-wrap items-center gap-3">
        <h1 class="font-serif text-4xl text-ink">{{ __('profile.title') }}</h1>
    </div>

    <p class="mt-3 text-[15px] text-[#6E5B70]">{{ __('profile.settings_subtitle') }}</p>

    @if (session('status') && Lang::has('profile.flash.' . session('status')))
        <div x-data="{ show: true }"
             x-init="setTimeout(() => show = false, 3000)"
             x-show="show"
             x-transition.opacity.duration.500ms
             data-auto-dismiss="3000"
             class="mt-6 rounded-xl border border-[#ECE4DC] bg-[#F8F4E9] px-4 py-3 text-sm text-[#502D55]">
            {{ __('profile.flash.' . session('status')) }}
        </div>
    @endif

    {{-- Hidden forms --}}
    <form id="send-verification" method="POST" action="{{ route('verification.send') }}" class="hidden">
        @csrf
    </form>

    {{-- Account information --}}
    <section id="info-card" class="{{ $card }} mt-10">
        <h2 class="font-serif text-2xl text-ink">{{ __('profile.info_title') }}</h2>
        <p class="mt-1 text-sm text-[#6E5B70]">{{ __('profile.info_hint') }}</p>

        <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="mt-8 space-y-6">
            @csrf
            @method('PATCH')

            {{--
                Cover and profile picture, like the profile page. With a saved picture the camera opens a small menu
                (Upload / Remove); without one it opens the file chooser. Remove only marks remove_cover / remove_avatar
                (hidden fields, applied on Save) and shows "removed, Undo". Script: public/js/picture-menu.js.
            --}}
            @php
                $gradient = 'h-28 overflow-hidden rounded-xl sm:h-36 bg-gradient-to-r from-[#502D55] via-[#935073] to-[#F6DBC0] rtl:bg-gradient-to-l';
                $menuBox = 'absolute top-full z-30 mt-2 hidden w-52 max-w-[calc(100vw-3rem)] rounded-[10px] border border-[#ECE4DC] bg-white p-1 text-sm shadow-lg';
                $menuItem = 'flex h-9 w-full items-center gap-2.5 rounded-md px-2.5 text-start transition-colors hover:bg-[#F8F4E9] focus:bg-[#F8F4E9] focus:outline-none';
                $upload = '<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>';
                $trash = '<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>';
                $chevron = '<svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"/></svg>';
                $undoLine = 'mt-2 text-sm text-[#6E5B70]';
                $undoButton = 'ms-1 font-semibold text-[#502D55] transition-colors hover:text-[#935073] focus-visible:rounded focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#502D55]';
            @endphp
            <div>
                {{-- Cover --}}
                <div class="relative" data-picture="cover" data-removed-line="cover-removed">
                    <div id="cover-preview" class="{{ $user->cover ? 'h-28 overflow-hidden rounded-xl sm:h-36 bg-[#2A1630]' : $gradient }}" data-picture-preview data-fallback-class="{{ $gradient }}" data-fallback-html="">
                        @if ($user->cover)
                            <img src="{{ $user->cover_url }}" alt="" class="h-full w-full object-cover">
                        @endif
                    </div>
                    <input id="cover" name="cover" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" tabindex="-1" data-picture-input>

                    <div class="absolute end-3 top-3">
                        @if ($user->cover)
                            <input type="hidden" name="remove_cover" value="0" data-picture-remove-field>
                            <button type="button" aria-haspopup="menu" aria-expanded="false" aria-controls="cover-menu" title="{{ __('profile.page.cover_hint') }}"
                                    class="inline-flex h-9 items-center gap-2 rounded-lg bg-white/90 px-3 text-sm font-medium text-[#502D55] transition-colors hover:bg-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white"
                                    data-picture-menu-button>
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/><circle cx="12" cy="13" r="3"/></svg> <span>{{ __('profile.page.change_cover') }}</span> {!! $chevron !!}
                            </button>
                            <div id="cover-menu" role="menu" aria-label="{{ __('profile.cover_menu') }}" class="{{ $menuBox }} end-0" data-picture-menu>
                                <button type="button" role="menuitem" tabindex="-1" class="{{ $menuItem }} text-[#2B1730]" data-picture-upload>{!! $upload !!} {{ __('profile.upload_cover') }}</button>
                                <button type="button" role="menuitem" tabindex="-1" class="{{ $menuItem }} text-[#B91C1C]" data-picture-remove>{!! $trash !!} {{ __('profile.remove_cover') }}</button>
                            </div>
                        @else
                            <label for="cover" title="{{ __('profile.page.cover_hint') }}" tabindex="0" role="button"
                                   class="inline-flex h-9 cursor-pointer items-center gap-2 rounded-lg bg-white/90 px-3 text-sm font-medium text-[#502D55] transition-colors hover:bg-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white"
                                   onkeydown="if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); this.control.click(); }" data-picture-chooser>
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/><circle cx="12" cy="13" r="3"/></svg> <span>{{ __('profile.page.change_cover') }}</span>
                            </label>
                        @endif
                    </div>
                </div>

                {{-- Profile picture --}}
                <div data-picture="avatar">
                <div class="relative -mt-10 ms-5 inline-block">
                    <x-ui.avatar :user="$user" size="h-20 w-20" text="text-2xl" id="avatar-preview" class="ring-4 ring-white" data-picture-preview
                                 data-fallback-class="inline-flex h-20 w-20 shrink-0 items-center justify-center overflow-hidden rounded-full bg-[#502D55] font-semibold text-white text-2xl ring-4 ring-white"
                                 :data-fallback-html="$user->initials" />
                    <input id="avatar" name="avatar" type="file" accept="image/jpeg,image/png,image/gif,image/webp" class="sr-only" tabindex="-1" data-picture-input>
                    @php $badge = 'absolute -bottom-1 -end-1 inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-full bg-[#502D55] text-white ring-2 ring-white transition-colors hover:bg-[#3D2143] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#502D55]'; @endphp
                    @if ($user->avatar)
                        <input type="hidden" name="remove_avatar" value="0" data-picture-remove-field>
                        <button type="button" aria-haspopup="menu" aria-expanded="false" aria-controls="avatar-menu" aria-label="{{ __('profile.picture_menu') }}" title="{{ __('profile.hint') }}" class="{{ $badge }}" data-picture-menu-button><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/><circle cx="12" cy="13" r="3"/></svg></button>
                        <div id="avatar-menu" role="menu" aria-label="{{ __('profile.picture_menu') }}" class="{{ $menuBox }} start-0" data-picture-menu>
                            <button type="button" role="menuitem" tabindex="-1" class="{{ $menuItem }} text-[#2B1730]" data-picture-upload>{!! $upload !!} {{ __('profile.upload_picture') }}</button>
                            <button type="button" role="menuitem" tabindex="-1" class="{{ $menuItem }} text-[#B91C1C]" data-picture-remove>{!! $trash !!} {{ __('profile.remove_picture') }}</button>
                        </div>
                    @else
                        <label for="avatar" title="{{ __('profile.hint') }}" tabindex="0" role="button" aria-label="{{ __('profile.upload_picture') }}" class="{{ $badge }}"
                               onkeydown="if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); this.control.click(); }" data-picture-chooser><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/><circle cx="12" cy="13" r="3"/></svg></label>
                    @endif
                </div>
                @if ($user->avatar)
                    <p class="{{ $undoLine }} hidden" role="status" data-picture-removed>{{ __('profile.picture_removed') }}<button type="button" class="{{ $undoButton }}" data-picture-undo>{{ __('profile.undo') }}</button></p>
                @endif
                </div>

                @if ($user->cover)
                <p class="{{ $undoLine }} hidden" role="status" id="cover-removed">{{ __('profile.cover_removed') }}<button type="button" class="{{ $undoButton }}" data-picture-undo>{{ __('profile.undo') }}</button></p>
                @endif
                @error('cover')
                    <p class="mt-2 text-xs text-[#B91C1C]">{{ $message }}</p>
                @enderror
                @error('avatar')
                    <p class="mt-2 text-xs text-[#B91C1C]">{{ $message }}</p>
                @enderror
            </div>

            {{-- Name --}}
            <div>
                <label for="name" class="{{ $label }}">{{ __('profile.name_label') }}</label>
                <input id="name" name="name" type="text"
                       value="{{ old('name', $user->name) }}"
                       required autocomplete="name" class="{{ $input }}">
                @error('name')
                    <p class="mt-1 text-xs text-[#B91C1C]">{{ $message }}</p>
                @enderror
            </div>

            {{-- Username (the profile address /u/{username}) --}}
            <div>
                <label for="username" class="{{ $label }}">{{ __('profile.username_label') }}</label>
                <input id="username" name="username" type="text" dir="ltr"
                       value="{{ old('username', $user->username) }}"
                       required minlength="3" maxlength="30" pattern="[a-z0-9_]{3,30}" autocomplete="off" spellcheck="false"
                       placeholder="{{ __('profile.username_hint') }}" title="{{ __('profile.username_hint') }}" class="{{ $latin }} placeholder:text-[#6E5B70]">
                @error('username')
                    <p class="mt-1 text-xs text-[#B91C1C]">{{ $message }}</p>
                @enderror
            </div>

            {{-- Bio --}}
            <div>
                <label for="bio" class="{{ $label }}">{{ __('profile.bio_label') }}</label>
                <textarea id="bio" name="bio" rows="2" maxlength="160" placeholder="{{ __('profile.bio_hint') }}" class="{{ $input }} block resize-none [unicode-bidi:plaintext] placeholder:text-[#6E5B70]">{{ old('bio', $user->bio) }}</textarea>
                @error('bio')
                    <p class="mt-1 text-xs text-[#B91C1C]">{{ $message }}</p>
                @enderror
            </div>

            {{-- Email --}}
            <div>
                <label for="email" class="{{ $label }}">{{ __('profile.email_label') }}</label>
                <input id="email" name="email" type="email" dir="ltr"
                       value="{{ old('email', $user->email) }}"
                       required autocomplete="username" class="{{ $latin }}">

                @error('email')
                    <p class="mt-1 text-xs text-[#B91C1C]">{{ $message }}</p>
                @enderror

                @if ($mustVerify)
                    <div class="mt-3 rounded-xl border border-[#F6DBC0] bg-[#F6DBC0]/40 px-4 py-3 text-sm text-[#2B1730]">
                        {{ __('profile.unverified_text') }}

                        <button type="submit" form="send-verification" class="font-semibold transition-colors hover:text-mauve">
                            {{ __('profile.resend_link') }}
                        </button>
                    </div>
                @endif
            </div>

            <div class="flex justify-end">
                <button type="submit" class="{{ $primary }}" data-save-shortcut>
                    {{ __('profile.save') }}
                </button>
            </div>
        </form>
    </section>

    {{-- Password --}}
    <section id="password-card" class="{{ $card }} mt-8">
        <h2 class="font-serif text-2xl text-ink">{{ __('profile.password_title') }}</h2>
        <p class="mt-1 text-sm text-[#6E5B70]">{{ __('profile.password_hint') }}</p>

        <form method="POST" action="{{ route('password.update') }}" class="mt-8 space-y-6">
            @csrf
            @method('PUT')

            <div>
                <label for="update_password_current_password" class="{{ $label }}">
                    {{ __('profile.current_password') }}
                </label>
                <input id="update_password_current_password" name="current_password"
                       type="password" dir="ltr" autocomplete="current-password" class="{{ $latin }}">

                @if ($errors->updatePassword->has('current_password'))
                    <p class="mt-1 text-xs text-[#B91C1C]">
                        {{ $errors->updatePassword->first('current_password') }}
                    </p>
                @endif
            </div>

            <div>
                <label for="update_password_password" class="{{ $label }}">
                    {{ __('profile.new_password') }}
                </label>
                <input id="update_password_password" name="password"
                       type="password" dir="ltr" autocomplete="new-password" class="{{ $latin }}">

                @if ($errors->updatePassword->has('password'))
                    <p class="mt-1 text-xs text-[#B91C1C]">
                        {{ $errors->updatePassword->first('password') }}
                    </p>
                @endif
            </div>

            <div>
                <label for="update_password_password_confirmation" class="{{ $label }}">
                    {{ __('profile.confirm_password') }}
                </label>
                <input id="update_password_password_confirmation" name="password_confirmation"
                       type="password" dir="ltr" autocomplete="new-password" class="{{ $latin }}">

                @if ($errors->updatePassword->has('password_confirmation'))
                    <p class="mt-1 text-xs text-[#B91C1C]">
                        {{ $errors->updatePassword->first('password_confirmation') }}
                    </p>
                @endif
            </div>

            <div class="flex flex-wrap items-center justify-between gap-4">
                <a href="{{ route('password.request') }}"
                   class="text-sm font-medium text-deep transition-colors hover:text-mauve">
                    {{ __('auth.forgot_password') }}
                </a>

                <button type="submit" class="{{ $primary }}" data-save-shortcut="focus">
                    {{ __('profile.update_password') }}
                </button>
            </div>
        </form>
    </section>

    {{-- Delete account --}}
    <section class="mt-8 rounded-3xl border border-[#B91C1C]/20 bg-white p-8 shadow-sm">
        <h2 class="font-serif text-2xl text-[#B91C1C]">{{ __('profile.delete_title') }}</h2>
        <p class="mt-1 text-sm text-[#6E5B70]">{{ __('profile.delete_text') }}</p>

        <button type="button" id="open-delete"
                class="mt-6 rounded-xl bg-[#B91C1C] px-6 py-2.5 text-sm font-semibold text-white hover:bg-[#991B1B]">
            {{ __('profile.delete_button') }}
        </button>
    </section>
</div>

{{-- Delete confirmation --}}
<dialog id="delete-dialog" class="w-full max-w-md rounded-3xl p-0 shadow-xl backdrop:bg-[#2A1630]/40">
    <form method="POST" action="{{ route('profile.destroy') }}" class="space-y-5 p-8 text-start">
        @csrf
        @method('DELETE')

        <div>
            <h2 class="font-serif text-2xl text-ink">{{ __('profile.delete_modal_title') }}</h2>
            <p class="mt-1 text-sm text-[#6E5B70]">{{ __('profile.delete_modal_text') }}</p>
        </div>

        <div>
            <label for="delete_password" class="{{ $label }}">
                {{ __('profile.current_password') }}
            </label>
            <input id="delete_password" name="password" type="password" dir="ltr"
                   autocomplete="current-password" class="{{ $latin }}">

            @if ($errors->userDeletion->has('password'))
                <p class="mt-1 text-xs text-[#B91C1C]">
                    {{ $errors->userDeletion->first('password') }}
                </p>
            @endif
        </div>

        <div class="flex justify-end gap-3 pt-2">
            <button type="button" id="cancel-delete"
                    class="rounded-xl px-5 py-2.5 text-sm text-[#6E5B70] hover:text-[#502D55]">
                {{ __('profile.cancel') }}
            </button>

            <button type="submit"
                    class="rounded-xl bg-[#B91C1C] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#991B1B]">
                {{ __('profile.delete_confirm') }}
            </button>
        </div>
    </form>
</dialog>

<script>
    (function () {
        // Delete account confirmation
        const dialog = document.getElementById('delete-dialog');

        document.getElementById('open-delete').addEventListener('click', function () {
            dialog.showModal();
        });

        document.getElementById('cancel-delete').addEventListener('click', function () {
            dialog.close();
        });

        @if ($errors->userDeletion->isNotEmpty())
            dialog.showModal();
        @endif

        @if ($errors->updatePassword->isNotEmpty())
            document.getElementById('password-card').scrollIntoView({ block: 'center' });
        @endif
    })();
</script>
<script type="module" src="{{ asset('js/picture-menu.js') }}?v={{ filemtime(public_path('js/picture-menu.js')) }}"></script>
@endsection
