<?php

declare(strict_types=1);

namespace App\AI;

use App\AI\Exception\LlmUnavailableException;

/**
 * Test double: returns queued responses and records every call. Never touches the network.
 */
final class FakeLlmClient implements LlmClient
{
    /** @var list<LlmResponse|\Throwable> */
    private array $queue = [];

    /** @var list<array{feature: string, messages: list<LlmMessage>, jsonSchema: array<string, mixed>|null}> */
    private array $calls = [];

    public function willReturn(string $content, int $inputTokens = 10, int $outputTokens = 5): void
    {
        $this->queue[] = new LlmResponse($content, 'fake', $inputTokens, $outputTokens);
    }

    public function willThrow(\Throwable $error): void
    {
        $this->queue[] = $error;
    }

    public function complete(string $feature, array $messages, ?array $jsonSchema = null): LlmResponse
    {
        $this->calls[] = ['feature' => $feature, 'messages' => $messages, 'jsonSchema' => $jsonSchema];

        $next = array_shift($this->queue)
            ?? throw LlmUnavailableException::failed($feature, 'no fake response queued');

        if ($next instanceof \Throwable) {
            throw $next;
        }

        return $next;
    }

    /**
     * @return list<array{feature: string, messages: list<LlmMessage>, jsonSchema: array<string, mixed>|null}>
     */
    public function calls(): array
    {
        return $this->calls;
    }
}
