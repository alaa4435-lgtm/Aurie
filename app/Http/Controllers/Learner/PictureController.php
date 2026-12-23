<?php

namespace App\Http\Controllers\Learner;

use App\Exceptions\PictureException;
use App\Http\Controllers\Controller;
use App\Models\LearnerPicture;
use App\Services\PictureService;
use App\Support\PictureSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * "My pictures" in the workspace: the learner's own list, upload and delete (JSON).
 */
class PictureController extends Controller
{
    public function __construct(private PictureService $pictures) {}

    public function index(Request $request): JsonResponse
    {
        return response()->json([
            'pictures' => $this->pictures->picturesOf($request->user())->map->toPanel()->values(),
            'starters' => $this->pictures->starters(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate(['picture' => ['required', 'file']], [
            'picture.required' => __('pictures.errors.missing'),
            'picture.file' => __('pictures.errors.missing'),
        ]);

        try {
            $picture = $this->pictures->store($request->user(), $request->file('picture'));
        } catch (PictureException $exception) {
            return response()->json(['message' => $exception->getMessage()], $exception->getCode());
        }

        return response()->json([
            'picture' => $picture->toPanel(),
            'message' => __('pictures.added', ['name' => $picture->name]),
            'left' => max(0, PictureSettings::maxCount() - $request->user()->pictures()->count()),
        ], 201);
    }

    public function destroy(LearnerPicture $picture): JsonResponse
    {
        $this->authorize('delete', $picture);

        $this->pictures->delete($picture);

        return response()->json(['message' => __('pictures.deleted', ['name' => $picture->name])]);
    }
}
