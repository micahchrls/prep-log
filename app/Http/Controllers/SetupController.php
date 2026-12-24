<?php

namespace App\Http\Controllers;

use App\Actions\FinishSetup;
use App\Enums\ActivityLevel;
use App\Http\Requests\StoreSetupRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SetupController extends Controller
{
    /**
     * Show the set-up form, or Today when set-up is already finished.
     */
    public function create(Request $request): Response|RedirectResponse
    {
        return $request->user()->profile === null
            ? Inertia::render('setup', ['activityLevels' => ActivityLevel::options()])
            : to_route('dashboard');
    }

    /**
     * Save the person's details and first weigh-in.
     */
    public function store(StoreSetupRequest $request, FinishSetup $finishSetup): RedirectResponse
    {
        $finishSetup->handle($request->user(), $request->profileDetails(), $request->float('weight_kg'));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Set-up finished.')]);

        return to_route('dashboard');
    }
}
