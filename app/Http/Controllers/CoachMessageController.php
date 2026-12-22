<?php

namespace App\Http\Controllers;

use App\Coach\AskCoach;
use App\Coach\CoachUnavailable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CoachMessageController extends Controller
{
    /**
     * Ask the coach. The answer is streamed as one JSON object per line: pieces of text, then "done" or "failed".
     */
    public function store(Request $request, AskCoach $askCoach): StreamedResponse
    {
        $question = $request->validate(['question' => ['required', 'string', 'max:2000']])['question'];

        try {
            $answer = $askCoach->handle($request->user(), $question);
        } catch (CoachUnavailable $exception) {
            throw ValidationException::withMessages(['question' => $exception->getMessage()]);
        }

        return response()->stream(function () use ($answer) {
            foreach ($answer as $piece) {
                yield json_encode($piece, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE)."\n";
            }
        }, headers: ['Content-Type' => 'application/x-ndjson', 'Cache-Control' => 'no-store, no-transform']);
    }

    /**
     * Delete the whole conversation.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->user()->coachMessages()->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Conversation cleared.')]);

        return to_route('coach');
    }
}
