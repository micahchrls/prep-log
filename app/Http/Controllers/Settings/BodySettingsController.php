<?php

namespace App\Http\Controllers\Settings;

use App\Actions\ChangeHealthAnswer;
use App\Actions\UpdateBodyDetails;
use App\Enums\ActivityLevel;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\BodyDetailsRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BodySettingsController extends Controller
{
    /**
     * Show the body details and the health answer.
     */
    public function edit(Request $request): Response
    {
        $profile = $request->user()->profile;

        return Inertia::render('settings/body', [
            'details' => [
                'date_of_birth' => $profile->date_of_birth->toDateString(),
                ...$profile->only(['height_cm', 'formula', 'activity_level', 'timezone']),
            ],
            'activityLevels' => ActivityLevel::options(),
            'trackingOnly' => $profile->tracking_only,
        ]);
    }

    /**
     * Save the body details.
     */
    public function update(BodyDetailsRequest $request, UpdateBodyDetails $updateBodyDetails): RedirectResponse
    {
        $updateBodyDetails->handle($request->user(), $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Body details saved.')]);

        return back();
    }

    /**
     * Save a new answer to the health question. Only its result is kept.
     */
    public function updateHealthAnswer(Request $request, ChangeHealthAnswer $changeHealthAnswer): RedirectResponse
    {
        $request->validate(
            ['health_condition' => ['required', 'boolean']],
            ['health_condition.required' => __('Answer yes or no.')],
        );

        $changeHealthAnswer->handle($request->user(), $request->boolean('health_condition'));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Answer saved.')]);

        return back();
    }
}
