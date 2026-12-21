@extends('layouts.admin')

@section('title', __('admin.dashboard.title'))

@section('content')
    <x-admin.page-header class="!mb-6" :title="__('admin.dashboard.title')" :subtitle="__('admin.dashboard.subtitle')" />

    <dl class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" data-stats>
        <x-admin.stat :label="__('admin.dashboard.stats.learners')" :value="$totals['learners']"
                      :detail="__('admin.dashboard.stats.learners_detail', ['active' => number_format($totals['active']), 'suspended' => number_format($totals['suspended'])])" />
        <x-admin.stat :label="__('admin.dashboard.stats.projects')" :value="$totals['projects']"
                      :detail="__('admin.dashboard.stats.projects_detail', ['count' => number_format($totals['completed_projects'])])" />
        <x-admin.stat :label="__('admin.dashboard.stats.stages_completed')" :value="$totals['stages_completed']"
                      :detail="__('admin.dashboard.stats.stages_detail', ['count' => number_format(array_sum(array_column($completedStages, 'total'))), 'days' => $days])" />
        <x-admin.stat :label="__('admin.dashboard.stats.deployments')" :value="$totals['deployments']"
                      :detail="trans_choice('admin.dashboard.stats.deployments_detail', $totals['completed_projects'], ['count' => number_format($totals['completed_projects'])])" />
    </dl>

    <div class="mt-4 grid gap-4 xl:grid-cols-2">
        <x-admin.area-chart name="signups" :title="__('admin.dashboard.charts.signups')" :series="$signups" :days="$days" />
        <x-admin.area-chart name="stages" :title="__('admin.dashboard.charts.stages')" :series="$completedStages" :days="$days" />
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/admin/area-chart.js') }}?v={{ filemtime(public_path('js/admin/area-chart.js')) }}"></script>
@endpush
