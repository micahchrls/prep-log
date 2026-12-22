<?php

namespace Tests\Support;

use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Support\Facades\Http;

/** Anthropic's streamed HTTP responses. */
class FakeClaudeStream
{
    /**
     * @param  list<string>  $pieces
     * @param  string|null  $stopReason  null for a stream that breaks off
     */
    public static function reply(array $pieces, ?string $stopReason = 'end_turn'): PromiseInterface
    {
        return self::events([
            ['type' => 'message_start', 'message' => ['id' => 'msg_test', 'model' => 'claude-opus-5-6', 'usage' => ['input_tokens' => 3000, 'output_tokens' => 1]]],
            ['type' => 'content_block_start', 'index' => 0, 'content_block' => ['type' => 'text', 'text' => '']],
            ...array_map(fn (string $piece): array => ['type' => 'content_block_delta', 'index' => 0, 'delta' => ['type' => 'text_delta', 'text' => $piece]], $pieces),
            ...$stopReason === null ? [] : [
                ['type' => 'content_block_stop', 'index' => 0],
                ['type' => 'message_delta', 'delta' => ['stop_reason' => $stopReason], 'usage' => ['output_tokens' => 400]],
                ['type' => 'message_stop'],
            ],
        ]);
    }

    public static function brokenBy(string $error): PromiseInterface
    {
        return self::events([
            ['type' => 'message_start', 'message' => ['id' => 'msg_test', 'model' => 'claude-opus-5-6', 'usage' => ['input_tokens' => 3000, 'output_tokens' => 1]]],
            ['type' => 'content_block_start', 'index' => 0, 'content_block' => ['type' => 'text', 'text' => '']],
            ['type' => 'content_block_delta', 'index' => 0, 'delta' => ['type' => 'text_delta', 'text' => 'You']],
            ['type' => 'error', 'error' => ['type' => $error, 'message' => 'Busy']],
        ]);
    }

    /** @param  list<array<string, mixed>>  $events */
    private static function events(array $events): PromiseInterface
    {
        return Http::response(
            implode('', array_map(fn (array $event): string => "event: {$event['type']}\ndata: ".json_encode($event)."\n\n", $events)),
            200,
            ['Content-Type' => 'text/event-stream'],
        );
    }
}
