<?php

namespace App\Http\Controllers;

use App\ActivityAction;
use App\Http\Requests\ProfileUpdateRequest;
use App\Services\ActivityLogService;
use App\Services\DeletedStatsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function __construct(private ActivityLogService $activity) {}

    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();

        // الصورة تُعالج وحدها، والباقي يُعبّأ كالمعتاد
        $user->fill($request->safe()->except(['avatar', 'remove_avatar', 'cover', 'remove_cover']));

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        if ($request->boolean('remove_avatar') && $user->avatar) {
            Storage::disk('public')->delete($user->avatar);
            $user->avatar = null;
        }

        if ($request->hasFile('avatar')) {
            if ($user->avatar) {
                Storage::disk('public')->delete($user->avatar);
            }
            $user->avatar = $request->file('avatar')->store('avatars', 'public');
        }

        // The cover: a new picture replaces the old one (its file is deleted), or it is removed
        if ($request->hasFile('cover') || ($request->boolean('remove_cover') && $user->cover)) {
            if ($user->cover) {
                Storage::disk('public')->delete($user->cover);
            }
            $user->cover = $request->hasFile('cover') ? $request->file('cover')->store('covers', 'public') : null;
        }

        // Logged with the names of the fields that changed (never their values)
        $changed = array_values(array_filter(['name', 'username', 'email', 'bio', 'avatar', 'cover'], fn (string $field): bool => $user->isDirty($field)));
        $user->save();

        if ($changed !== []) {
            $this->activity->log(ActivityAction::ProfileUpdated, $user, implode(', ', $changed));
        }

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Storage::disk('public')->delete(array_filter([$user->avatar, $user->cover]));

        Auth::logout();

        DB::transaction(function () use ($user): void {
            app(DeletedStatsService::class)->rememberUser($user);
            $user->delete();
        });

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
