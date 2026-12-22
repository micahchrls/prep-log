<?php

namespace App\Coach;

use App\Enums\AiRequestKind;
use App\Enums\AiRequestStatus;
use App\Enums\CoachAccess;
use App\Enums\CoachRole;
use App\Models\AiRequest;
use App\Models\CoachMessage;
use App\Models\User;
use Generator;
use Illuminate\Support\Facades\DB;
use Laravel\Ai\Enums\Lab;
use Laravel\Ai\Messages\AssistantMessage;
use Laravel\Ai\Messages\Message;
use Laravel\Ai\Messages\UserMessage;
use Laravel\Ai\Responses\Data\FinishReason;
use Laravel\Ai\Streaming\Events\StreamEnd;
use Laravel\Ai\Streaming\Events\TextDelta;
use Throwable;

class AskCoach
{
    private const TIMEOUT_SECONDS = 120;

    private const EARLIER_MESSAGES = 20;

    public function __construct(private AiBudget $budget) {}

    /**
     * Check everything that can refuse the question, then return the answer in pieces. Nothing is sent until the first
     * piece is read.
     *
     * @return Generator<int, array<string, string>>
     *
     * @throws CoachUnavailable
     */
    public function handle(User $user, string $question): Generator
    {
        abort_if($user->profile->tracking_only, 403);
        CoachAccess::for($user)->ensureReady();

        $earlier = $this->earlierMessages($user);
        $agent = new CoachAgent(CoachContext::for($user), $earlier);
        $sent = $agent->instructions().implode('', array_map(fn (Message $message): string => (string) $message->content, $earlier)).$question;

        return $this->answer(
            $user, $question, $agent,
            $this->budget->reserve($user, AiRequestKind::Chat, $sent, CoachAgent::MAX_TOKENS),
        );
    }

    /**
     * @return Generator<int, array<string, string>>
     */
    private function answer(User $user, string $question, CoachAgent $agent, AiRequest $request): Generator
    {
        // PHP's own limit, often 30 seconds, can count the time spent waiting for the answer.
        set_time_limit(self::TIMEOUT_SECONDS + 30);

        $text = '';
        $end = null;

        try {
            $events = $agent->stream($question, provider: Lab::Anthropic, model: config()->string('coach.model'), timeout: self::TIMEOUT_SECONDS);

            foreach ($events as $event) {
                if ($event instanceof TextDelta) {
                    $text .= $event->delta;

                    yield ['type' => 'text', 'text' => $event->delta];
                } elseif ($event instanceof StreamEnd) {
                    $end = $event;
                }
            }
        } catch (Throwable $exception) {
            report($exception);
        }

        $isFinished = $end?->reason === FinishReason::Stop->value && trim($text) !== '';
        $this->budget->settle($request, $end?->usage, $isFinished ? AiRequestStatus::Completed : AiRequestStatus::Failed);

        if (! $isFinished) {
            yield ['type' => 'failed', 'message' => match ($end?->reason) {
                FinishReason::ContentFilter->value => __('The coach can\'t answer this question. Try asking it another way.'),
                FinishReason::Length->value => __('The answer got too long and was cut off. Try a narrower question.'),
                default => __('The answer was interrupted. Try again.'),
            }];

            return;
        }

        DB::transaction(fn () => $user->coachMessages()->createMany([
            ['role' => CoachRole::User, 'text' => $question],
            ['role' => CoachRole::Assistant, 'text' => $text],
        ]));

        yield ['type' => 'done'];
    }

    /**
     * @return list<Message>
     */
    private function earlierMessages(User $user): array
    {
        return array_values($user->coachMessages()->latest('id')->limit(self::EARLIER_MESSAGES)->get()->reverse()
            ->map(fn (CoachMessage $message): Message => $message->role === CoachRole::User
                ? new UserMessage($message->text)
                : new AssistantMessage($message->text))
            ->all());
    }
}
