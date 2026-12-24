<?php

namespace App\Coach;

use App\Enums\AiRequestKind;
use App\Enums\AiRequestStatus;
use App\Models\AiRequest;
use App\Models\User;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Laravel\Ai\Responses\Data\TextUsage;

/** Keeps AI spending within the monthly and daily limits. */
class AiBudget
{
    /**
     * Reserve the most a request can cost, before it is sent. One lock covers everyone, because the monthly limit does.
     *
     * @param  string  $sent  all text the request sends
     * @param  int  $imageTokens  what its images cost, from imageTokens()
     *
     * @throws CoachUnavailable
     */
    public function reserve(User $user, AiRequestKind $kind, string $sent, int $maxOutputTokens, int $imageTokens = 0): AiRequest
    {
        // Text is counted high on purpose: a token is usually about four characters.
        $worstCase = $this->cost((int) ceil(mb_strlen($sent) / 2) + $imageTokens, $maxOutputTokens);

        try {
            return Cache::lock('ai-budget', 10)->block(config()->integer('coach.lock_wait_seconds'), function () use ($user, $kind, $worstCase): AiRequest {
                $this->checkDay($user);
                $this->checkMonth($worstCase);

                return $user->aiRequests()->create([
                    'kind' => $kind,
                    'model' => config()->string('coach.model'),
                    'cost_microdollars' => $worstCase,
                    'status' => AiRequestStatus::Reserved,
                ]);
            });
        } catch (LockTimeoutException) {
            throw new CoachUnavailable(__('The coach is busy. Try again in a moment.'));
        }
    }

    /**
     * Replace the reservation with the actual cost. It stays when the usage is unknown, which the package reports as
     * zero tokens.
     */
    public function settle(AiRequest $request, ?TextUsage $usage, AiRequestStatus $status): void
    {
        $isKnown = $usage !== null && $usage->inputTokens > 0;

        $request->update([
            'status' => $status,
            ...$isKnown ? [
                'input_tokens' => $usage->inputTokens,
                'output_tokens' => $usage->outputTokens,
                'cost_microdollars' => $this->cost($usage->inputTokens, $usage->outputTokens),
            ] : [],
        ]);
    }

    /**
     * What an image counts as input: one token for each started 28 by 28 pixels. Anthropic would shrink a larger image
     * than the app stores, so its limits don't matter here.
     *
     * @see https://platform.claude.com/docs/en/build-with-claude/vision
     */
    public static function imageTokens(int $width, int $height): int
    {
        return (int) (ceil($width / 28) * ceil($height / 28));
    }

    /** In millionths of a dollar. */
    private function cost(int $inputTokens, int $outputTokens): int
    {
        return $inputTokens * config()->integer('coach.input_price') + $outputTokens * config()->integer('coach.output_price');
    }

    private function checkDay(User $user): void
    {
        $limit = config()->integer('coach.daily_requests');
        $midnight = now($user->profile->timezone)->startOfDay()->utc();

        if ($user->aiRequests()->where('created_at', '>=', $midnight)->count() >= $limit) {
            throw new CoachUnavailable(__('You have used all :limit coach requests for today. You get :limit more at midnight.', ['limit' => $limit]));
        }
    }

    private function checkMonth(int $worstCase): void
    {
        $dollars = config()->integer('coach.monthly_dollars');
        $month = now()->utc()->startOfMonth();
        $spent = (int) AiRequest::query()->where('created_at', '>=', $month)->sum('cost_microdollars');

        if ($spent + $worstCase > $dollars * 1_000_000) {
            throw new CoachUnavailable(__('The coach has used its $:dollars for this month. It is back on :date (UTC).', [
                'dollars' => $dollars,
                'date' => $month->addMonth()->format('j F'),
            ]));
        }
    }
}
