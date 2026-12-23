<?php

namespace App\Http\Controllers\Admin;

use App\ActivityAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdatePictureSettingsRequest;
use App\Http\Requests\Admin\UpdateSettingsRequest;
use App\Services\ActivityLogService;
use App\Support\AiSettings;
use App\Support\PictureSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Site settings: for now the AI mentor (on or off, daily limit per learner). Every change is logged.
 */
class SettingsController extends Controller
{
    public function __construct(private ActivityLogService $activity) {}

    public function edit(): View
    {
        return view('admin.settings.edit', [
            'enabled' => AiSettings::enabled(),
            'dailyLimit' => AiSettings::dailyLimit(),
            'configured' => AiSettings::configured(),
            'model' => config('ai.model'),
            'pictures' => [
                'enabled' => PictureSettings::enabled(),
                'maxMb' => PictureSettings::maxMb(),
                'maxCount' => PictureSettings::maxCount(),
            ],
        ]);
    }

    public function update(UpdateSettingsRequest $request): RedirectResponse
    {
        $before = [AiSettings::enabled(), AiSettings::dailyLimit()];
        $after = [$request->boolean('ai_enabled'), $request->filled('ai_daily_limit') ? $request->integer('ai_daily_limit') : null];

        if ($before !== $after) {
            AiSettings::update(...$after);

            $this->activity->log(ActivityAction::SettingsUpdated, $request->user(), $this->describe($before, $after));
        }

        return redirect()->route('admin.settings.edit')->with('status', __('admin.settings.saved'));
    }

    /**
     * The Pictures card: uploads on or off, size and count. A change is logged as "changed the picture settings".
     */
    public function updatePictures(UpdatePictureSettingsRequest $request): RedirectResponse
    {
        $before = [PictureSettings::enabled(), PictureSettings::maxMb(), PictureSettings::maxCount()];
        $after = [$request->boolean('pictures_enabled'), $request->integer('pictures_max_mb'), $request->integer('pictures_max_count')];

        if ($before !== $after) {
            PictureSettings::update(...$after);

            $changes = array_filter([
                $before[0] !== $after[0] ? 'uploads: '.($before[0] ? 'on' : 'off').' → '.($after[0] ? 'on' : 'off') : null,
                $before[1] !== $after[1] ? "size: {$before[1]} → {$after[1]} MB" : null,
                $before[2] !== $after[2] ? "per learner: {$before[2]} → {$after[2]}" : null,
            ]);

            $this->activity->log(ActivityAction::PictureSettingsUpdated, $request->user(), implode('; ', $changes));
        }

        return redirect()->route('admin.settings.edit')->with('status', __('admin.settings.pictures_saved'));
    }

    /**
     * What changed, in English for the log, e.g. "AI assistant: on → off; daily limit: 30 → no limit".
     *
     * @param  array{0: bool, 1: int|null}  $before
     * @param  array{0: bool, 1: int|null}  $after
     */
    private function describe(array $before, array $after): string
    {
        $state = fn (bool $on): string => $on ? 'on' : 'off';
        $limit = fn (?int $value): string => $value === null ? 'no limit' : (string) $value;
        $changes = [];

        if ($before[0] !== $after[0]) {
            $changes[] = 'AI assistant: '.$state($before[0]).' → '.$state($after[0]);
        }

        if ($before[1] !== $after[1]) {
            $changes[] = 'daily limit: '.$limit($before[1]).' → '.$limit($after[1]);
        }

        return implode('; ', $changes);
    }
}
