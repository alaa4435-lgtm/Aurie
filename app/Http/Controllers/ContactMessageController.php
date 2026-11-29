<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreContactMessageRequest;
use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;

class ContactMessageController extends Controller
{
    /**
     * Save a message sent from the contact page.
     * Honeypot submissions get the same success response but are not stored.
     */
    public function store(StoreContactMessageRequest $request): RedirectResponse
    {
        if (! $request->isLikelySpam()) {
            ContactMessage::create([
                ...$request->validated(),
                'user_id' => $request->user()?->id,
                'ip_address' => $request->ip(),
            ]);
        }

        return redirect()
            ->route('contact')
            ->with('status', 'contact-message-sent');
    }
}
