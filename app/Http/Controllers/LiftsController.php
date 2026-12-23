<?php

namespace App\Http\Controllers;

use App\Concerns\LogValidationRules;
use App\Enums\CoachAccess;
use App\Enums\MuscleGroup;
use App\Guidance\TrendSentences;
use App\Models\Exercise;
use App\Models\LiftSet;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Query\JoinClause;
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
            'lastTimes' => $this->lastTimes($user, $date),
            'exercises' => Exercise::query()->availableTo($user)->orderBy('name')->get()
                ->map(fn (Exercise $exercise): array => [
                    'id' => $exercise->id,
                    'name' => $exercise->name,
                    'isBodyweight' => $exercise->is_bodyweight,
                ]),
            // For the muscle map, which someone tracking only doesn't have.
            'muscleGroups' => $user->profile->tracking_only ? [] : MuscleGroup::options(),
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
     * For every exercise, its sets on the latest day before a date, and the last of them for the next set to start from.
     *
     * @return list<array{exerciseId: int, date: string, summary: string, weightKg: float, reps: int}>
     */
    private function lastTimes(User $user, string $date): array
    {
        $latestDays = LiftSet::query()
            ->selectRaw('exercise_id, max(date) as latest_date')
            ->where('user_id', $user->id)
            ->where('date', '<', $date)
            ->groupBy('exercise_id');

        return array_values($user->liftSets()
            ->select('lift_sets.*')
            ->joinSub($latestDays, 'latest_days', fn (JoinClause $join) => $join
                ->on('latest_days.exercise_id', '=', 'lift_sets.exercise_id')
                ->on('latest_days.latest_date', '=', 'lift_sets.date'))
            ->with('exercise')
            ->orderBy('lift_sets.id')
            ->get()
            ->groupBy('exercise_id')
            ->map(function (Collection $sets): array {
                $last = $sets->reverse()->firstOrFail();

                return [
                    'exerciseId' => $last->exercise_id,
                    'date' => $last->date->toDateString(),
                    'summary' => $this->describe($sets),
                    'weightKg' => $last->weight_kg,
                    'reps' => $last->reps,
                ];
            })
            ->all());
    }

    /**
     * Such as "60 kg × 8, 2 sets of 70 kg × 5" or "Body weight + 10 kg × 6".
     *
     * @param  Collection<int, LiftSet>  $sets  of one exercise
     */
    private function describe(Collection $sets): string
    {
        $load = fn (LiftSet $set): string => match (true) {
            ! $set->exercise->is_bodyweight => "{$set->weight_kg} kg",
            $set->weight_kg === 0.0 => 'Body weight',
            default => "Body weight + {$set->weight_kg} kg",
        };

        return $sets->toBase()
            ->map(fn (LiftSet $set): string => "{$load($set)} × {$set->reps}")
            ->chunkWhile(fn (string $text, int $key, $chunk): bool => $text === $chunk->last())
            ->map(fn ($equal): string => ($equal->count() > 1 ? "{$equal->count()} sets of " : '').$equal->first())
            ->implode(', ');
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
     * @return array{exerciseId: int, summary: string|null, points: list<array{date: string, e1rm: float}>}|null
     */
    private function strength(User $user, ?int $exerciseId): ?array
    {
        if ($exerciseId === null) {
            return null;
        }

        $exercise = Exercise::query()->findOrFail($exerciseId);
        $best = $user->liftSeries($exercise)->bestByDate();
        $points = array_map(
            fn (string $date, float $e1rm): array => ['date' => $date, 'e1rm' => round($e1rm, 1)],
            array_keys($best),
            $best,
        );

        return [
            'exerciseId' => $exerciseId,
            'summary' => TrendSentences::strength($exercise->name, $points),
            'points' => $points,
        ];
    }
}
