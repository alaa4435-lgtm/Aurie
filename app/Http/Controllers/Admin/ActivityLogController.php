<?php

namespace App\Http\Controllers\Admin;

use App\ActivityAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FilterActivityRequest;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function __invoke(FilterActivityRequest $request): View
    {
        $filters = $request->validated();
        // Links with dates only (no range) are a custom range
        $range = $filters['range'] ?? (isset($filters['from']) || isset($filters['to']) ? 'custom' : null);
        [$from, $to] = match ($range) {
            '7', '30' => [today()->subDays((int) $range - 1), null],
            'custom' => [$filters['from'] ?? null, $filters['to'] ?? null],
            default => [null, null],
        };

        $logs = ActivityLog::query()
            ->with(['user:id,name,email,avatar', 'subjectUser:id,name,email'])
            ->when($filters['user'] ?? null, function ($query, string $search) {
                $like = '%'.addcslashes($search, '%_\\').'%';

                // Rows by a matching user, or admin rows about a matching account (its email is the description)
                $query->where(fn ($rows) => $rows
                    ->whereHas('user', fn ($user) => $user->whereAny(['name', 'email'], 'like', $like))
                    ->orWhere(fn ($about) => $about
                        ->whereIn('action', array_map(fn (ActivityAction $action) => $action->value, ActivityAction::accountActions()))
                        ->where(fn ($account) => $account
                            ->where('description', 'like', $like)
                            ->orWhereIn('description', User::query()->select('email')->where('name', 'like', $like)))));
            })
            // The account the action was about; deleted accounts (no subject any more) by the email in the description
            ->when($filters['subject'] ?? null, function ($query, string $search) {
                $like = '%'.addcslashes($search, '%_\\').'%';

                $query->where(fn ($rows) => $rows
                    ->whereHas('subjectUser', fn ($subject) => $subject->whereAny(['name', 'email'], 'like', $like))
                    ->orWhere(fn ($gone) => $gone
                        ->whereNull('subject_user_id')
                        ->whereIn('action', array_map(fn (ActivityAction $action) => $action->value, ActivityAction::accountActions()))
                        ->where('description', 'like', $like)));
            })
            ->when($filters['action'] ?? null, fn ($query, string $action) => $query->where('action', $action))
            ->when($filters['group'] ?? null, fn ($query, string $group) => $query->whereIn('action', array_column(ActivityAction::groups()[$group], 'value')))
            ->when($from, fn ($query) => $query->where('created_at', '>=', Carbon::parse($from)->startOfDay()))
            ->when($to, fn ($query) => $query->where('created_at', '<=', Carbon::parse($to)->endOfDay()))
            ->when($filters['date'] ?? null, fn ($query, string $date) => $query->where('created_at', '<=', Carbon::parse($date)->endOfDay()))
            ->latest()
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.activity.index', [
            'logs' => $logs,
            'days' => $logs->getCollection()->groupBy(fn (ActivityLog $log): string => $log->created_at->toDateString()),
            'accountNames' => $this->accountNames($logs->getCollection()),
            'filters' => $filters,
            'range' => $range,
        ]);
    }

    /**
     * Names of the accounts the admin rows are about (their description is the account's email).
     * Deleted accounts are missing: the page then shows the email.
     *
     * @param  Collection<int, ActivityLog>  $logs
     * @return Collection<string, string>
     */
    private function accountNames(Collection $logs): Collection
    {
        $emails = $logs
            ->whereIn('action', array_column(ActivityAction::accountActions(), 'value'))
            ->pluck('description')->filter()->unique();

        return $emails->isEmpty() ? collect() : User::query()->whereIn('email', $emails)->pluck('name', 'email');
    }
}
