<?php

namespace App\Http\Controllers;

use App\Models\LearnerPicture;
use App\Services\PictureService;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Sends one learner picture. Public on purpose: a published site and the sandboxed preview (which has no
 * cookies) must load it. The address holds a random 40-letter key, so it cannot be guessed, and there is no list.
 */
class PictureFileController extends Controller
{
    public function __invoke(string $path, PictureService $pictures): StreamedResponse
    {
        $picture = LearnerPicture::query()->where('path', $path)->firstOrFail();
        $disk = Storage::disk(config('pictures.disk'));
        $file = $pictures->storagePath($picture->path);

        abort_unless($disk->exists($file), 404);

        return $disk->response($file, $picture->name, [
            'Content-Type' => $picture->mime,
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
            'Cross-Origin-Resource-Policy' => 'cross-origin',
        ], 'inline');
    }
}
