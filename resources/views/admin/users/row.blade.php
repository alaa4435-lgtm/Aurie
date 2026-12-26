{{-- One user: a table row from md, a small card in a list below. $user has stages_total, stages_completed, last_active_at --}}
@php
    $label = 'text-xs text-[#6E5B70] md:hidden';
    $cell = 'md:px-3 md:py-3 xl:px-5';
    $menuItem = 'flex w-full items-center rounded-md px-3 py-2 text-start text-sm transition-colors focus:outline-none focus-visible:outline focus-visible:outline-2 focus-visible:-outline-offset-2';
@endphp
<tr role="row" class="relative flex flex-wrap items-center gap-x-4 gap-y-2 px-4 py-3 transition-colors hover:bg-[#F8F4E9]/60 md:table-row md:p-0" data-user-row="{{ $user->id }}">
    <td role="cell" class="order-1 min-w-0 flex-1 md:max-w-0 {{ $cell }}">
        <div class="flex items-center gap-3">
            <x-ui.avatar :user="$user" size="h-9 w-9" />
            <div class="min-w-0">
                <div class="flex items-center gap-2">
                    {{-- Stretched link: the whole row opens the user --}}
                    <a href="{{ route('admin.users.show', $user) }}" class="min-w-0 font-medium text-[#2B1730] transition-colors after:absolute after:inset-0 hover:text-[#935073] focus-visible:outline-none focus-visible:after:rounded-lg focus-visible:after:outline focus-visible:after:outline-2 focus-visible:after:-outline-offset-2 focus-visible:after:outline-[#502D55]"><span class="block truncate" dir="auto">{{ $user->name }}</span></a>
                    @if ($user->isAdmin())
                        <span class="shrink-0 rounded bg-[#EFE7F1] px-1.5 py-1 text-[10px] font-semibold uppercase leading-none tracking-wider text-[#502D55] rtl:tracking-normal" data-admin-chip>{{ __('admin.users.roles.admin') }}</span>
                    @endif
                </div>
                <div class="truncate text-xs text-[#6E5B70] rtl:text-right" dir="ltr" title="{{ $user->email }}">{{ $user->email }}</div>
            </div>
        </div>
    </td>

    <td role="cell" class="order-3 basis-full {{ $cell }}" data-progress>
        @if ($user->isAdmin())
            <span class="{{ $label }}">{{ __('admin.users.progress') }}:</span>
            <span class="text-[#6E5B70]">—</span>
        @elseif ($user->stages_total > 0)
            <div class="h-1.5 w-full overflow-hidden rounded-full bg-[#ECE4DC] md:w-28" aria-hidden="true">
                <div class="h-full rounded-full bg-[#502D55]" style="width: {{ round($user->stages_completed / $user->stages_total * 100, 1) }}%"></div>
            </div>
            <span class="mt-1 block whitespace-nowrap text-xs text-[#6E5B70]">{{ __('admin.users.stages', ['done' => $user->stages_completed, 'total' => $user->stages_total]) }}</span>
        @else
            <span class="whitespace-nowrap text-xs text-[#6E5B70]">{{ __('admin.users.no_projects') }}</span>
        @endif
    </td>

    <td role="cell" class="order-4 whitespace-nowrap text-[13px] text-[#6E5B70] {{ $cell }}">
        <span class="{{ $label }}">{{ __('admin.users.last_active') }}:</span>
        @if ($user->last_active_at)
            <x-admin.time-tip :time="$user->last_active_at">{{ $user->last_active_at->diffForHumans(['short' => app()->getLocale() === 'en']) }}</x-admin.time-tip>
        @else
            {{ __('admin.users.not_active') }}
        @endif
    </td>

    <td role="cell" class="order-5 whitespace-nowrap text-[13px] text-[#6E5B70] {{ $cell }}">
        <span class="{{ $label }}">{{ __('admin.users.joined') }}:</span>
        {{ $user->created_at->translatedFormat('j M Y') }}
    </td>

    <td role="cell" @class(['order-6', $cell, 'hidden md:table-cell' => ! $user->isSuspended()]) data-status>
        @if ($user->isSuspended())
            <x-admin.badge tone="red" class="!py-0.5 !text-[10px]">{{ __('admin.users.statuses.suspended') }}</x-admin.badge>
        @endif
    </td>

    <td role="cell" class="order-2 md:py-3 md:pe-3 md:ps-1 md:text-end">
        <div class="relative z-10 inline-block text-start data-[open=true]:z-40" data-menu data-open="false">
            <button type="button" id="menu-button-{{ $user->id }}" aria-haspopup="menu" aria-expanded="false" aria-controls="menu-{{ $user->id }}" aria-label="{{ __('admin.users.actions', ['name' => $user->name]) }}" data-menu-button
                    class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-[#6E5B70] transition-colors hover:bg-[#EFE7F1] hover:text-[#502D55] focus:outline-none focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#502D55] aria-expanded:bg-[#EFE7F1] aria-expanded:text-[#502D55]">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="5" cy="12" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="19" cy="12" r="1.8"/></svg>
            </button>

            <div class="absolute end-0 top-full mt-1 hidden rounded-xl border border-[#ECE4DC] bg-white p-1.5 shadow-[0_12px_32px_-8px_rgba(43,23,48,0.3)] data-[above=true]:bottom-full data-[above=true]:top-auto data-[above=true]:mb-1 data-[above=true]:mt-0" data-menu-panel>
                <div id="menu-{{ $user->id }}" role="menu" aria-labelledby="menu-button-{{ $user->id }}" class="w-44" data-menu-items>
                    <a href="{{ route('admin.users.show', $user) }}" role="menuitem" tabindex="-1" class="{{ $menuItem }} text-[#2B1730] hover:bg-[#F8F4E9] focus-visible:outline-[#502D55]">{{ __('admin.users.view') }}</a>
                    @foreach (['suspend', 'reactivate', 'delete'] as $ability)
                        @can($ability, $user)
                            <button type="button" role="menuitem" tabindex="-1" data-menu-ask="{{ $ability }}" @class([$menuItem, 'text-[#2B1730] hover:bg-[#F8F4E9] focus-visible:outline-[#502D55]' => $ability !== 'delete', 'text-[#B91C1C] hover:bg-[#FEE2E2] focus-visible:outline-[#B91C1C]' => $ability === 'delete'])>{{ __('admin.users.'.$ability) }}</button>
                        @endcan
                    @endforeach
                </div>

                {{-- The questions, inside the menu --}}
                @foreach (['suspend' => ['admin.users.suspend', 'PATCH'], 'reactivate' => ['admin.users.reactivate', 'PATCH'], 'delete' => ['admin.users.destroy', 'DELETE']] as $ability => [$route, $method])
                    @can($ability, $user)
                        <form method="POST" action="{{ route($route, $user) }}" role="alertdialog" aria-labelledby="{{ $ability }}-{{ $user->id }}-title" aria-describedby="{{ $ability }}-{{ $user->id }}-text" class="hidden w-72 max-w-[calc(100vw-3rem)] whitespace-normal p-2.5" data-menu-confirm="{{ $ability }}">
                            @csrf
                            @method($method)
                            <p id="{{ $ability }}-{{ $user->id }}-title" class="break-words text-sm font-semibold text-[#2B1730]">{{ __('admin.users.'.$ability.'_title', ['name' => $user->name]) }}</p>
                            <p id="{{ $ability }}-{{ $user->id }}-text" class="mt-1 text-xs leading-5 text-[#6E5B70]">{{ __('admin.users.'.$ability.'_text') }}</p>
                            @if ($ability === 'delete')
                                <x-admin.confirm-email :user="$user" :id="'delete-'.$user->id.'-email'" class="mt-2" />
                            @endif
                            <div class="mt-3 flex justify-end gap-2">
                                <button type="button" data-menu-cancel class="h-9 rounded-lg border border-[#ECE4DC] bg-white px-3 text-[13px] font-semibold text-[#502D55] transition-colors hover:bg-[#F8F4E9] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#502D55]">{{ __('admin.cancel') }}</button>
                                <button type="submit" @class(['h-9 rounded-lg px-3 text-[13px] font-semibold text-white transition-colors focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2', 'bg-[#B91C1C] hover:bg-[#991B1B] focus-visible:outline-[#B91C1C]' => $ability !== 'reactivate', 'bg-[#502D55] hover:bg-[#3F2244] focus-visible:outline-[#502D55]' => $ability === 'reactivate'])>{{ __('admin.users.'.$ability) }}</button>
                            </div>
                        </form>
                    @endcan
                @endforeach
            </div>
        </div>
    </td>
</tr>
