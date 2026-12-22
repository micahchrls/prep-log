<?php

namespace App\Http\Controllers;

use App\Concerns\LogValidationRules;
use App\Enums\CoachAccess;
use App\Models\Exercise;
use App\Models\LiftSet;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LiftsController extends Controller
{
    use LogValidationRules;

    /**
     * Show the Lifts screen.
     */
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $date = $this->chosenLogDate($request, $user->profile);
        $keyLiftIds = array_values($user->keyLifts()->orderBy('name')->get()
            ->map(fn (Exercise $exercise): int => $exercise->id)->all());
        $loggedIds = array_values($user->liftSets()->latest('date')->latest('id')->get(['exercise_id'])
            ->map(fn (LiftSet $set): int => $set->exercise_id)->unique()->all());

        return Inertia::render('lifts', [
            'today' => $user->profile->today()->toDateString(),
            'date' => $date,
            'coachAccess' => CoachAccess::for($user),
            'sets' => $this->sets($user, $date),
            'exercises' => Exercise::query()->availableTo($user)->orderBy('name')->get()
                ->map(fn (Exercise $exercise): array => [
                    'id' => $exercise->id,
                    'name' => $exercise->name,
                    'isBodyweight' => $exercise->is_bodyweight,
                ]),
            'keyLiftIds' => $keyLiftIds,
            'maxKeyLifts' => User::MAX_KEY_LIFTS,
            'loggedExerciseIds' => $loggedIds,
            'strength' => $this->strength($user, $this->chosenExercise($request, $keyLiftIds, $loggedIds)),
        ]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function sets(User $user, string $date): array
    {
        return array_values($user->liftSets()->where('date', $date)->orderBy('id')->get()
            ->map(fn (LiftSet $set): array => [
                'id' => $set->id,
                'date' => $set->date->toDateString(),
                'exerciseId' => $set->exercise_id,
                'weightKg' => $set->weight_kg,
                'reps' => $set->reps,
                'rpe' => $set->rpe,
            ])->all());
    }

    /**
     * The exercise to chart: the one in the address, else a key lift, else the last one logged. Only exercises with sets.
     *
     * @param  list<int>  $keyLiftIds
     * @param  list<int>  $loggedIds  most recent first
     */
    private function chosenExercise(Request $request, array $keyLiftIds, array $loggedIds): ?int
    {
        $asked = filter_var($request->query('exercise'), FILTER_VALIDATE_INT);

        return array_find(
            [$asked, ...$keyLiftIds, ...$loggedIds],
            fn (int|false $id): bool => in_array($id, $loggedIds, true),
        ) ?: null;
    }

    /**
     * @return array{exerciseId: int, points: list<array{date: string, e1rm: float}>}|null
     */
    private function strength(User $user, ?int $exerciseId): ?array
    {
        if ($exerciseId === null) {
            return null;
        }

        $best = $user->liftSeries(Exercise::query()->findOrFail($exerciseId))->bestByDate();

        return [
            'exerciseId' => $exerciseId,
            'points' => array_map(
                fn (string $date, float $e1rm): array => ['date' => $date, 'e1rm' => round($e1rm, 1)],
                array_keys($best),
                $best,
            ),
        ];
    }
}
