@extends('legal.layout')

@section('title', __('guide.title'))
@section('lead', __('guide.lead'))

@php
    $sections = \App\Support\UserGuide::sections();
    // The guide is linked from the footers and the learner top bar, not from the legal icon tabs
    $legalNav = false;
    $hasVideo = file_exists(public_path('videos/aurie-demo.mp4'));
@endphp

@if ($hasVideo)
    @section('top')
        {{-- Shown only once public/videos/aurie-demo.mp4 exists --}}
        <section aria-labelledby="guide-video-title" class="max-w-4xl" data-guide-video>
            <h2 id="guide-video-title" class="text-xl font-bold text-[#2B1730]">{{ __('guide.video_title') }}</h2>
            <p class="mt-1 text-[#6E5B70]">{{ __('guide.video_text') }}</p>
            <div class="mt-4 aspect-video overflow-hidden rounded-xl border border-[#ECE4DC] bg-[#2A1630]">
                <video controls preload="metadata" playsinline poster="{{ asset('images/guide/video-poster.webp') }}" class="h-full w-full">
                    <source src="{{ asset('videos/aurie-demo.mp4') }}" type="video/mp4">
                    {{ __('guide.video_fallback') }}
                </video>
            </div>
        </section>
    @endsection
@endif
