<?php

namespace App\Coach;

use App\Concerns\FoodValidationRules;
use App\Concerns\LogValidationRules;
use App\Enums\AiRequestKind;
use App\Models\User;
use Illuminate\Support\Facades\Validator;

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

        $draft = Validator::make($this->rounded($answer), [
            'date' => ['nullable', ...array_filter($this->logDateRules($user->profile), fn (mixed $rule): bool => $rule !== 'required')],
            ...$this->foodLineRules(),
        ]);

        if ($draft->fails()) {
            throw new CoachUnavailable(__('The coach\'s draft had figures that can\'t be right. Change the text, or add the entries yourself.'));
        }

        return ['date' => $answer['date'] ?? null, 'lines' => array_values($draft->validated()['lines'])];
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
