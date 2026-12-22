<?php

namespace App\Coach;

use App\Enums\AiRequestKind;
use App\Enums\AiRequestStatus;
use App\Enums\CoachAccess;
use App\Models\User;
use Illuminate\JsonSchema\JsonSchemaTypeFactory;
use Laravel\Ai\Enums\Lab;
use Laravel\Ai\ObjectSchema;
use Laravel\Ai\Responses\Data\FinishReason;
use Throwable;

class AskForDraft
{
    private const TIMEOUT_SECONDS = 60;

    public function __construct(private AiBudget $budget) {}

    /**
     * Send typed text once and return the data read from it, which the caller must still validate.
     *
     * @return array<string, mixed>
     *
     * @throws CoachUnavailable
     */
    public function handle(User $user, AiRequestKind $kind, DraftAgent $agent, string $text): array
    {
        CoachAccess::for($user)->ensureReady();

        $request = $this->budget->reserve($user, $kind, $this->everythingSent($agent, $text), DraftAgent::MAX_TOKENS);

        try {
            $response = $agent->prompt($text, provider: Lab::Anthropic, model: config()->string('coach.model'), timeout: self::TIMEOUT_SECONDS);
        } catch (Throwable $exception) {
            report($exception);
            $this->budget->settle($request, null, AiRequestStatus::Failed);

            throw new CoachUnavailable(__('The coach didn\'t answer. Your text is still here, so you can try again.'));
        }

        // Anything but a normal finish can still hold data that looks right.
        $isFinished = $response->steps->last()?->finishReason === FinishReason::Stop;
        $this->budget->settle($request, $response->usage, $isFinished ? AiRequestStatus::Completed : AiRequestStatus::Failed);

        if (! $isFinished) {
            throw new CoachUnavailable(__('The coach couldn\'t finish this draft. Change the text, or add the entries yourself.'));
        }

        return $response->structured;
    }

    private function everythingSent(DraftAgent $agent, string $text): string
    {
        $schema = (new ObjectSchema($agent->schema(new JsonSchemaTypeFactory)))->toSchema();

        return $agent->instructions().json_encode($schema).$text;
    }
}
