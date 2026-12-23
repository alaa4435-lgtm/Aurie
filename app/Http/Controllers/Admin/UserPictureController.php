<?php

namespace App\Http\Controllers\Admin;

use App\ActivityAction;
use App\Exceptions\PictureException;
use App\Http\Controllers\Controller;
use App\Models\LearnerPicture;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\PictureService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * An admin adds a picture to a learner's account or deletes one (same limits and checks). Both are logged.
 */
class UserPictureController extends Controller
{
    public function __construct(private PictureService $pictures, private ActivityLogService $activity) {}

    public function store(Request $request, User $user): RedirectResponse
    {
        abort_if($user->isAdmin(), 404);

        $request->validate(['picture' => ['required', 'file']], [
            'picture.required' => __('pictures.errors.missing'),
            'picture.file' => __('pictures.errors.missing'),
        ]);

        try {
            $picture = $this->pictures->store($user, $request->file('picture'), byAdmin: true);
        } catch (PictureException $exception) {
            return back()->withErrors(['picture' => $exception->getMessage()]);
        }

        $this->activity->log(ActivityAction::PictureAdded, $request->user(), $picture->name.' · '.$user->email, subject: $user);

        return back()->with('toast', __('pictures.added', ['name' => $picture->name]));
    }

    public function destroy(Request $request, User $user, LearnerPicture $picture): RedirectResponse
    {
        abort_unless($picture->user_id === $user->id, 404);

        $this->pictures->delete($picture);
        $this->activity->log(ActivityAction::PictureDeleted, $request->user(), $picture->name.' · '.$user->email, subject: $user);

        return back()->with('toast', __('pictures.deleted', ['name' => $picture->name]));
    }
}
