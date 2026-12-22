<?php

namespace App\Models;

use Database\Factories\AiMessageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One question to the AI mentor and its answer. No personal data: the summary names the mode and the file only.
 */
class AiMessage extends Model
{
    /** @use HasFactory<AiMessageFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    public const MODE_EXPLAIN = 'explain';

    public const MODE_HINT = 'hint';

    public const MODE_CHECK = 'check';

    public const STATUS_OK = 'ok';

    public const STATUS_ERROR = 'error';

    protected $fillable = [
        'user_id', 'project_id', 'stage_id', 'mode', 'hint_level',
        'request_summary', 'response', 'status', 'latency_ms',
    ];

    protected function casts(): array
    {
        return [
            'hint_level' => 'integer',
            'latency_ms' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function stage(): BelongsTo
    {
        return $this->belongsTo(Stage::class);
    }
}
