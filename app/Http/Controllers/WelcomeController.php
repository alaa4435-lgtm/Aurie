<?php

namespace App\Http\Controllers;

use App\Models\Stage;
use App\Models\Template;
use Illuminate\View\View;

class WelcomeController extends Controller
{
    /**
     * The AI assistant modes offered in the workspace: explain, hint, check my work.
     */
    private const ASSISTANT_MODES = 3;

    /**
     * Show the public landing page with live platform stats.
     */
    public function __invoke(): View
    {
        return view('welcome', ['stats' => $this->stats()]);
    }

    /**
     * @return array{templates: int, stages: string, assistant_modes: int}
     */
    private function stats(): array
    {
        // A stage is a guide + build pair, so count the build steps.
        $stageCounts = Template::active()
            ->withCount(['stages' => fn ($query) => $query->builds()])
            ->pluck('stages_count');
        $globalStageCount = Stage::where('is_global', true)->builds()->count();

        $fewestStages = (int) $stageCounts->min() + $globalStageCount;
        $mostStages = (int) $stageCounts->max() + $globalStageCount;

        return [
            'templates' => $stageCounts->count(),
            'stages' => $fewestStages === $mostStages ? (string) $mostStages : "{$fewestStages}–{$mostStages}",
            'assistant_modes' => self::ASSISTANT_MODES,
        ];
    }
}
