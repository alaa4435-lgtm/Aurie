<?php

namespace App\Http\Controllers\Admin;

use App\ActivityAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FilterActivityRequest;
use App\Models\ActivityLog;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function __invoke(FilterActivityRequest $request): View
    {
        $filters = $request->validated();

        $logs = ActivityLog::query()
            ->with('user:id,name,email,avatar')
            ->when($filters['user'] ?? null, function ($query, string $search) {
                $like = '%'.addcslashes($search, '%_\\').'%';

                // Rows by a matching user, or admin rows about a matching account (its email is the description)
                $query->where(fn ($rows) => $rows
                    ->whereHas('user', fn ($user) => $user->whereAny(['name', 'email'], 'like', $like))
                    ->orWhere(fn ($about) => $about
                        ->whereIn('action', array_map(fn (ActivityAction $action) => $action->value, ActivityAction::accountActions()))
                        ->where('description', 'like', $like)));
            })
            ->when($filters['action'] ?? null, fn ($query, string $action) => $query->where('action', $action))
            ->when($filters['from'] ?? null, fn ($query, string $from) => $query->where('created_at', '>=', Carbon::parse($from)->startOfDay()))
            ->when($filters['to'] ?? null, fn ($query, string $to) => $query->where('created_at', '<=', Carbon::parse($to)->endOfDay()))
            ->latest()
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.activity.index', [
            'logs' => $logs,
            'filters' => $filters,
            'actions' => ActivityAction::cases(),
        ]);
    }
}
