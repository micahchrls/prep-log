<?php

namespace App\Http\Controllers;

use App\Coach\CoachUnavailable;
use App\Coach\NoPhotoReview;
use App\Coach\ReviewPhotos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class PhotoReviewController extends Controller
{
    /**
     * Review the chosen photos and save the result.
     */
    public function store(Request $request, ReviewPhotos $reviewPhotos): RedirectResponse
    {
        $chosen = $request->validate([
            'photo_ids' => ['required', 'array', 'list', 'max:'.ReviewPhotos::MAX_PHOTOS],
            'photo_ids.*' => ['bail', 'string', 'uuid', 'distinct'],
        ])['photo_ids'];

        try {
            $reviewPhotos->handle($request->user(), $chosen);
        } catch (NoPhotoReview $exception) {
            throw ValidationException::withMessages(['note' => $exception->getMessage()]);
        } catch (CoachUnavailable $exception) {
            throw ValidationException::withMessages(['review' => $exception->getMessage()]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Review saved.')]);

        return back();
    }

    public function destroy(Request $request, string $photoReview): RedirectResponse
    {
        $request->user()->photoReviews()->findOrFail($photoReview)->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Review deleted.')]);

        return back();
    }
}
