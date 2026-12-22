<?php

namespace Tests\Support;

use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Support\Facades\Http;

/** Anthropic's HTTP responses, for tests that need the real request or an answer that went wrong. */
class FakeClaude
{
    public const URL = 'https://api.anthropic.com/v1/messages';

    /**
     * @param  array<string, mixed>|string  $answer  text, or data to send as JSON
     * @param  array<string, int>|null  $usage
     */
    public static function reply(
        array|string $answer,
        string $stopReason = 'end_turn',
        ?array $usage = ['input_tokens' => 1000, 'output_tokens' => 200],
    ): PromiseInterface {
        return Http::response(array_filter([
            'id' => 'msg_test',
            'type' => 'message',
            'role' => 'assistant',
            'model' => 'claude-opus-5-6',
            'content' => [['type' => 'text', 'text' => is_array($answer) ? json_encode($answer) : $answer]],
            'stop_reason' => $stopReason,
            'usage' => $usage,
        ], fn (mixed $value): bool => $value !== null));
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    public static function food(array $changes = []): array
    {
        return ['name' => 'Porridge, 60 g oats', 'calories' => 230, 'protein' => 8, 'carbs' => 38.5, 'fat' => 4.5, ...$changes];
    }
}
