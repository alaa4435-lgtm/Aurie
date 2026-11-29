@extends('legal.layout')

@section('title', __('privacy.privacy_title'))
@section('updated', '2026-11-14')

@section('toc')
    @foreach (__('privacy.privacy_sections') as $section)
        <li><a href="#section-{{ $loop->iteration }}">{{ $section['heading'] }}</a></li>
    @endforeach
@endsection

@section('content')
    @foreach (__('privacy.privacy_sections') as $section)
        <section id="section-{{ $loop->iteration }}">
            <h2>{{ $section['heading'] }}</h2>
            @foreach ($section['paragraphs'] as $paragraph)
                <p>{{ $paragraph }}</p>
            @endforeach
        </section>
    @endforeach
@endsection
