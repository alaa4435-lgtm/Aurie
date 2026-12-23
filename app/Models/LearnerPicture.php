<?php

namespace App\Models;

use Database\Factories\LearnerPictureFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A picture a learner uploaded. They write its clean `name` in their code (url("sunset.jpg")); the preview and
 * the published site turn that name into the picture's address. `path` is the random file on the private disk.
 */
class LearnerPicture extends Model
{
    /** @use HasFactory<LearnerPictureFactory> */
    use HasFactory;

    protected $fillable = ['user_id', 'name', 'original_name', 'path', 'mime', 'size', 'width', 'height'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'size' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The picture's public address: the random path is the key, so it cannot be guessed.
     */
    public function url(): string
    {
        return route('pictures.file', $this->path);
    }

    /**
     * @return array{id: int, name: string, url: string, size: int, width: int, height: int}
     */
    public function toPanel(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'url' => $this->url(),
            'size' => $this->size,
            'width' => $this->width,
            'height' => $this->height,
        ];
    }
}
