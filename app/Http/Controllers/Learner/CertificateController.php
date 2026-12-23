<?php

namespace App\Http\Controllers\Learner;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use Illuminate\View\View;

class CertificateController extends Controller
{
    /**
     * The printable certificate page (owner only). "?print=1" opens the print dialog on load:
     * the stage complete dialog links here for "Print or save as PDF".
     */
    public function show(Certificate $certificate): View
    {
        $this->authorize('view', $certificate);

        $certificate->load(['user', 'stage.template', 'project']);

        return view('learner.certificates.show', [
            'certificate' => $certificate,
            'backUrl' => $certificate->project ? route('projects.show', $certificate->project) : route('projects.index'),
        ]);
    }
}
