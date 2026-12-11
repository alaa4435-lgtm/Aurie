{{--
    The one lesson layout for code + result (step screens, "learn" / "The full code", compare):
      [ code panel | result panel ]   same h-10 header strip, same height (the result's page is scaled to fit)
      [ beige card ]                  the explanation (the default slot), under both
    On phones: the result, the code, then the card.
    From lg the guide script (sizePanels in stage-guide/partials/script) caps the row so the panels and the card
    fit above the bottom bar: a long code block then scrolls inside, the result shrinks to fit.
    Slots: $code (required), $result (optional: without it the code takes the whole width), the card (optional).
--}}
<div {{ $attributes->merge(['class' => 'mt-5']) }} data-panels-block>
    <div @class(['grid grid-cols-[minmax(0,1fr)] gap-4', 'lg:grid-cols-2' => isset($result)]) data-panels>
        <div class="flex min-w-0 flex-col" data-panel-code>{{ $code }}</div>
        @isset($result)
            <div class="flex min-h-[10rem] min-w-0 flex-col gap-3 max-lg:order-first" data-panel-result>{{ $result }}</div>
        @endisset
    </div>

    @if ($slot->isNotEmpty())
        <div class="mt-4 rounded-2xl bg-[#F8F4E9] p-4 sm:p-5" data-below-panels>{{ $slot }}</div>
    @endif
</div>
