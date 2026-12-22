<?php

namespace App\Coach;

use App\Enums\AiRequestKind;
use App\Enums\AiRequestStatus;
use App\Enums\CoachAccess;
use App\Models\User;
use Illuminate\JsonSchema\JsonSchemaTypeFactory;
use Illuminate\Support\Facades\Validator;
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

        // PHP's own limit, often 30 seconds, can count the time spent waiting for the answer.
        set_time_limit(self::TIMEOUT_SECONDS + 30);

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

    /**
     * Check what the coach answered. A draft is all right or not shown at all.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $rules
     * @return array<string, mixed>
     *
     * @throws CoachUnavailable
     */
    public function validated(array $data, array $rules): array
    {
        $validator = Validator::make($data, $rules);

        if ($validator->fails()) {
            throw new CoachUnavailable(__('The coach\'s draft had figures that can\'t be right. Change the text, or add the entries yourself.'));
        }

        return $validator->validated();
    }

    private function everythingSent(DraftAgent $agent, string $text): string
    {
        $schema = (new ObjectSchema($agent->schema(new JsonSchemaTypeFactory)))->toSchema();

        return $agent->instructions().json_encode($schema).$text;
    }
}
