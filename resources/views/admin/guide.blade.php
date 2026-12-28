{{-- The Admin Guide: the same page as the User Guide (legal/guide), with its own words and pictures (App\Support\AdminGuide) --}}
@extends('legal.layout')

@section('title', __('admin_guide.title'))
@section('lead', __('admin_guide.lead'))

@php
    $legalNav = false;
    $origin = new \App\Support\LegalOrigin('dashboard');
@endphp
