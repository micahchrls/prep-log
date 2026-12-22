<?php

namespace App\Coach;

use App\Concerns\FoodValidationRules;
use App\Concerns\LogValidationRules;
use App\Enums\AiRequestKind;
use App\Models\User;

class DraftFood
{
    use FoodValidationRules, LogValidationRules;

    public function __construct(private AskForDraft $askForDraft) {}

    /**
     * Turn typed food into a draft, without saving anything.
     *
     * @return array{date: string|null, lines: list<array<string, mixed>>}
     *
     * @throws CoachUnavailable
     */
    public function handle(User $user, string $text): array
    {
        $answer = $this->askForDraft->handle($user, AiRequestKind::FoodDraft, new FoodDraftAgent($user->profile->today()), $text);

        if (($answer['lines'] ?? null) === []) {
            throw new CoachUnavailable(__('The coach found no food in this text. Say what you ate and how much.'));
        }

        $draft = $this->askForDraft->validated($this->rounded($answer), [
            'date' => $this->draftDateRules($user->profile),
            ...$this->foodLineRules(),
        ]);

        return ['date' => $draft['date'] ?? null, 'lines' => array_values($draft['lines'])];
    }

    /**
     * Entries have one decimal at most. A second one from the coach is no reason to reject its draft.
     *
     * @param  array<string, mixed>  $answer
     * @return array<string, mixed>
     */
    private function rounded(array $answer): array
    {
        array_walk_recursive($answer, function (mixed &$value): void {
            $value = is_float($value) ? round($value, 1) : $value;
        });

        return $answer;
    }
}
