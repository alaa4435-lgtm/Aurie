@extends('layouts.admin')

@section('title', __('admin.dashboard.title'))

@section('content')
    <x-admin.page-header :title="__('admin.dashboard.title')" :subtitle="__('admin.dashboard.subtitle')" />

    <section aria-labelledby="learners-heading">
        <h2 id="learners-heading" class="text-sm font-semibold text-[#2B1730]">{{ __('admin.dashboard.learners') }}</h2>
        <dl class="mt-3 grid gap-4 sm:grid-cols-3" data-stats="learners">
            <x-admin.stat :label="__('admin.dashboard.stats.learners')" :value="$totals['learners']" />
            <x-admin.stat :label="__('admin.dashboard.stats.active')" :value="$totals['active']" />
            <x-admin.stat :label="__('admin.dashboard.stats.suspended')" :value="$totals['suspended']" />
        </dl>
    </section>

    <section aria-labelledby="learning-heading" class="mt-8">
        <h2 id="learning-heading" class="text-sm font-semibold text-[#2B1730]">{{ __('admin.dashboard.learning') }}</h2>
        <dl class="mt-3 grid gap-4 sm:grid-cols-2 xl:grid-cols-4" data-stats="learning">
            <x-admin.stat :label="__('admin.dashboard.stats.projects')" :value="$totals['projects']" />
            <x-admin.stat :label="__('admin.dashboard.stats.completed_projects')" :value="$totals['completed_projects']" />
            <x-admin.stat :label="__('admin.dashboard.stats.stages_completed')" :value="$totals['stages_completed']" />
            <x-admin.stat :label="__('admin.dashboard.stats.deployments')" :value="$totals['deployments']" />
        </dl>
    </section>

    <div class="mt-8 grid gap-6 xl:grid-cols-2">
        <x-admin.bar-chart :title="__('admin.dashboard.charts.signups')" :series="$signups" :days="$days" />
        <x-admin.bar-chart :title="__('admin.dashboard.charts.stages')" :series="$completedStages" :days="$days" />
    </div>
@endsection
