<?php

namespace App\Http\Controllers;

use App\Enums\CoachAccess;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CoachController extends Controller
{
    /**
     * Show the coach, or what is needed before it can be used.
     */
    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('coach', [
            'access' => CoachAccess::for($user),
            'hasConsented' => $user->profile->coach_consented_at !== null,
            // Someone tracking only can't ask questions. Their conversation is kept, but not shown.
            ...$user->profile->tracking_only ? [] : [
                'messages' => $user->coachMessages()->orderBy('id')->get(['id', 'role', 'text']),
            ],
        ]);
    }
}
