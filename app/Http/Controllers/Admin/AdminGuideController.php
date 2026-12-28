<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AdminGuide;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * The guide for admins. Learners have their own at /guide (App\Support\UserGuide).
 */
class AdminGuideController extends Controller
{
    public function show(): View
    {
        return view('admin.guide', ['sections' => AdminGuide::sections()]);
    }

    /**
     * One screenshot; the address has the file's time, so a retaken picture is never the old one from the browser's cache.
     */
    public function picture(string $picture): BinaryFileResponse
    {
        $file = AdminGuide::picturePath($picture);

        abort_unless(is_file($file), 404);

        return response()->file($file, [
            'Content-Type' => 'image/webp',
            'Cache-Control' => 'private, max-age=604800',
        ]);
    }
}
