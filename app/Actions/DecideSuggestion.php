<?php

namespace App\Actions;

use App\Enums\CheckInResult;
use App\Enums\SuggestionDecision;
use App\Enums\TargetSource;
use App\Models\CheckIn;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DecideSuggestion
{
    public function __construct(private SetTarget $setTarget) {}

    /**
     * Accept or reject the target a check-in suggested. Accepting applies it from today.
     *
     * @throws ValidationException
     */
    public function handle(User $user, int $checkInId, bool $accept): void
    {
        DB::transaction(function () use ($user, $checkInId, $accept): void {
            $user->lockForChange();
            abort_if($user->profile->tracking_only, 403);

            $checkIn = CheckIn::query()->whereRelation('goal', 'user_id', $user->id)->findOrFail($checkInId);
            $suggestion = $checkIn->suggestion() ?? abort(404);

            if ($checkIn->decision !== null) {
                throw ValidationException::withMessages([
                    'decision' => $checkIn->decision === SuggestionDecision::Expired
                        ? __('This suggestion has expired.')
                        : __('You already decided on this suggestion.'),
                ]);
            }

            // Possible when the formula changed after the check-in.
            if ($accept && $suggestion->calories() < $user->profile->calorieFloor()) {
                throw ValidationException::withMessages([
                    'decision' => __('This target is now below :floor kcal, the lowest Prep Log allows for you. Reject it instead.', [
                        'floor' => number_format($user->profile->calorieFloor()),
                    ]),
                ]);
            }

            // Possible when weight fell after the check-in.
            if ($accept && $checkIn->result === CheckInResult::Lower && $user->bodyFigures()?->isUnderweight()) {
                throw ValidationException::withMessages([
                    'decision' => __('Your weight now gives a BMI below 18.5, so eating less isn\'t safe. Reject it instead.'),
                ]);
            }

            $checkIn->update([
                'decision' => $accept ? SuggestionDecision::Accepted : SuggestionDecision::Rejected,
                'decided_at' => now(),
            ]);

            if ($accept) {
                $this->setTarget->handle($checkIn->goal, $suggestion, TargetSource::CheckIn);
            }
        });
    }
}
