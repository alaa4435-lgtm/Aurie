<?php

namespace App\Http\Controllers\Learner;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CertificatePinController extends Controller
{
    /**
     * Pin a certificate to the profile's Overview, or unpin it. At most Certificate::MAX_PINNED are pinned.
     */
    public function __invoke(Request $request, Certificate $certificate): RedirectResponse
    {
        $this->authorize('view', $certificate);

        $back = route('profile.show', ['username' => $request->user()->username, 'tab' => 'certificates']);

        if ($certificate->pinned) {
            $certificate->forceFill(['pinned' => false, 'pinned_at' => null])->save();

            return redirect()->to($back)->with('profile-status', __('profile.page.unpinned'));
        }

        if (Certificate::query()->where('user_id', $certificate->user_id)->where('pinned', true)->count() >= Certificate::MAX_PINNED) {
            return redirect()->to($back)->withErrors(['pin' => __('profile.page.errors.pin_limit', ['max' => Certificate::MAX_PINNED])]);
        }

        $certificate->forceFill(['pinned' => true, 'pinned_at' => now()])->save();

        return redirect()->to($back)->with('profile-status', __('profile.page.pinned'));
    }
}
