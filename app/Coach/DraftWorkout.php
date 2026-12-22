<?php

namespace App\Coach;

use App\Concerns\LiftValidationRules;
use App\Concerns\LogValidationRules;
use App\Enums\AiRequestKind;
use App\Models\ExerciseList;
use App\Models\User;

class DraftWorkout
{
    use LiftValidationRules, LogValidationRules;

    private const KG_PER_POUND = 0.45359237;

    public function __construct(private AskForDraft $askForDraft) {}

    /**
     * Turn a typed workout into a draft, without saving anything.
     *
     * @return array{date: string|null, lines: list<array<string, mixed>>}
     *
     * @throws CoachUnavailable
     */
    public function handle(User $user, string $text): array
    {
        $exercises = ExerciseList::for($user);
        $agent = new WorkoutDraftAgent($user->profile->today(), $exercises->names());
        $answer = $this->askForDraft->handle($user, AiRequestKind::WorkoutDraft, $agent, $text);

        $lines = $this->askForDraft->validated($answer, [
            'lines' => ['present', 'list'],
            'lines.*' => ['array:exercise,is_bodyweight,weight,unit,sets,reps,rpe'],
            'lines.*.exercise' => ['required', 'string'],
            'lines.*.is_bodyweight' => ['required', 'boolean'],
            'lines.*.weight' => ['present', 'nullable', 'numeric'],
            'lines.*.unit' => ['required', 'in:kg,lb'],
            'lines.*.sets' => ['required'],
            'lines.*.reps' => ['present'],
            'lines.*.rpe' => ['present'],
        ])['lines'];

        if ($lines === []) {
            throw new CoachUnavailable(__('The coach found no sets in this text. Say the exercise, weight, sets and reps.'));
        }

        if (array_any($lines, fn (array $line): bool => $line['weight'] === null || $line['reps'] === null)) {
            throw new CoachUnavailable(__('Some sets have no weight or reps. Add them to the text and try again.'));
        }

        $draft = ['date' => $answer['date'] ?? null, 'lines' => array_values(array_map(function (array $line) use ($exercises): array {
            $known = $exercises->find($line['exercise']);

            return [
                'exercise' => $known->name ?? $exercises->tidy($line['exercise']),
                'is_new' => $known === null,
                'is_bodyweight' => $known->is_bodyweight ?? $line['is_bodyweight'],
                'weight_kg' => round($line['weight'] * ($line['unit'] === 'lb' ? self::KG_PER_POUND : 1), 2),
                'count' => $line['sets'],
                'reps' => $line['reps'],
                'rpe' => $line['rpe'],
            ];
        }, $lines))];

        $this->askForDraft->validated($draft, [
            'date' => $this->draftDateRules($user->profile),
            ...$this->workoutLineRules($exercises, $draft['lines']),
        ]);

        return $draft;
    }
}
