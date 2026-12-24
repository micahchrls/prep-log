<?php

namespace App\Http\Controllers;

use App\Actions\AddPhoto;
use App\Actions\DeletePhoto;
use App\Enums\PhotoPose;
use App\Http\Requests\AddPhotoRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class ProgressPhotoController extends Controller
{
    public function store(AddPhotoRequest $request, AddPhoto $addPhoto): RedirectResponse
    {
        $addPhoto->handle(
            $request->user(),
            $request->validated('date'),
            PhotoPose::from($request->validated('pose')),
            $request->file('photo'),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Photo saved.')]);

        return back();
    }

    /**
     * The photo itself, for its owner only.
     */
    public function show(Request $request, string $photo): Response
    {
        $image = Storage::get($request->user()->progressPhotos()->findOrFail($photo)->path);
        abort_if($image === null, 404);

        return response($image, 200, [
            'Content-Type' => 'image/jpeg',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function destroy(Request $request, string $photo, DeletePhoto $deletePhoto): RedirectResponse
    {
        Inertia::flash('toast', $deletePhoto->handle($request->user(), $photo)
            ? ['type' => 'success', 'message' => __('Photo deleted.')]
            : ['type' => 'error', 'message' => __('The photo couldn\'t be deleted. Try again.')]);

        return back();
    }
}
