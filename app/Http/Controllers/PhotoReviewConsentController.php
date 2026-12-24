<?php

namespace App\Http\Controllers;

use App\Enums\BodyPart;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PhotoReviewConsentController extends Controller
{
    /**
     * Agree to send photos for a review.
     */
    public function store(Request $request): RedirectResponse
    {
        abort_if($request->user()->profile->tracking_only, 403);

        $request->user()->profile->update(['photo_review_consented_at' => now()]);

        return to_route('body', ['part' => BodyPart::Photos]);
    }

    /**
     * Withdraw that consent. No more photos are sent from then on.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->user()->profile->update(['photo_review_consented_at' => null]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Photo reviews are off. No more photos are sent.')]);

        return to_route('body', ['part' => BodyPart::Photos]);
    }
}
