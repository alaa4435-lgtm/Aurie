{{--
    The help sheet behind the "?" icon: a fragment that public/js/help-sheet.js fetches once, on the first open, and adds to
    the page. Bottom sheet on phones, centred dialog from 640px. Text: guide.php (App\Support\HelpSheet, from App\Support\UserGuide); styles: learner.css.
--}}
@php($items = \App\Support\HelpSheet::items())

<dialog class="help-sheet" role="dialog" aria-modal="true" aria-labelledby="help-sheet-title" data-help-sheet>
    <div class="help-sheet__panel">
        <div class="help-sheet__head" data-help-drag>
            <span class="help-sheet__grabber" aria-hidden="true"></span>
            <div class="help-sheet__heading">
                <h2 id="help-sheet-title" class="help-sheet__title">{{ __('guide.help.title') }}</h2>
                <p class="help-sheet__subtitle">{{ __('guide.help.subtitle') }}</p>
            </div>
            <button type="button" class="help-sheet__close" aria-label="{{ __('guide.zoom_close') }}" data-help-close>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
            </button>
        </div>

        <div class="help-sheet__body" data-help-body>
            <div class="help-chips" role="group" aria-label="{{ __('guide.help.topics_label') }}">
                @foreach (['all', ...\App\Support\HelpSheet::TOPICS] as $topic)
                    <button type="button" class="help-chip" aria-pressed="{{ $loop->first ? 'true' : 'false' }}" data-help-topic="{{ $topic }}">{{ __("guide.help.topics.{$topic}") }}</button>
                @endforeach
            </div>

            <div class="help-items">
                @foreach ($items as $item)
                    <div class="help-item" data-help-item="{{ $item['topic'] }}">
                        <h3>
                            <button type="button" id="help-question-{{ $loop->iteration }}" class="help-question" aria-expanded="{{ $loop->first ? 'true' : 'false' }}" aria-controls="help-answer-{{ $loop->iteration }}" data-help-question>
                                <span>{{ $item['question'] }}</span>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                            </button>
                        </h3>

                        <div id="help-answer-{{ $loop->iteration }}" role="region" aria-labelledby="help-question-{{ $loop->iteration }}" @class(['help-answer', 'hidden' => ! $loop->first])>
                            @if ($item['steps'])
                                <ol role="list">
                                    @foreach ($item['steps'] as $step)
                                        <li class="help-step">
                                            <span class="help-step__number" aria-hidden="true">{{ $loop->iteration }}</span>
                                            <div class="help-step__text">
                                                <p>{{ \App\Support\UserGuide::text($step['text']) }}</p>

                                                @if ($step['picture'])
                                                    <x-guide.shot :picture="$step['picture']" class="mt-2.5" data-help-zoom />
                                                    @if ($step['legend'])
                                                        <x-guide.legend :lines="$step['legend']" />
                                                    @endif
                                                @endif
                                            </div>
                                        </li>
                                    @endforeach
                                </ol>
                                @if ($item['note'])
                                    <p class="help-note">{{ $item['note'] }}</p>
                                @endif
                            @else
                                <p>{{ \App\Support\UserGuide::text($item['answer']) }}</p>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            <a href="{{ route('guide') }}" class="help-sheet__guide" data-help-guide>{{ __('guide.help.open_guide') }}</a>
        </div>
    </div>
</dialog>

<x-guide.lightbox />
