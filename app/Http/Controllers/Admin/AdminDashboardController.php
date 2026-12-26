<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminStatsService;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    /**
     * Days shown in the overview charts.
     */
    public const CHART_DAYS = 14;

    public function __invoke(AdminStatsService $stats): View
    {
        return view('admin.dashboard', [
            'totals' => $stats->totals(),
            'recentStages' => $stats->recentStages(self::CHART_DAYS),
            'inactiveLearners' => $stats->inactiveLearners(),
            'aiToday' => $stats->aiRequestsToday(),
            'signups' => $stats->signupsPerDay(self::CHART_DAYS),
            'completedStages' => $stats->completedStagesPerDay(self::CHART_DAYS),
            'days' => self::CHART_DAYS,
        ]);
    }
}
