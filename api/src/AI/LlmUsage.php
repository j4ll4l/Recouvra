<?php

declare(strict_types=1);

namespace App\AI;

/**
 * Keeps the metadata of the LLM calls made during this process (used by the evaluation command).
 */
final class LlmUsage
{
    /** @var list<array{feature: string, model: string, inputTokens: int, outputTokens: int, costUsd: float, durationMs: int, content: string}> */
    private array $calls = [];

    public function record(string $feature, LlmResponse $response, float $costUsd, int $durationMs): void
    {
        $this->calls[] = [
            'feature' => $feature,
            'model' => $response->model,
            'inputTokens' => $response->inputTokens,
            'outputTokens' => $response->outputTokens,
            'costUsd' => $costUsd,
            'durationMs' => $durationMs,
            'content' => $response->content,
        ];
    }

    public function reset(): void
    {
        $this->calls = [];
    }

    /**
     * @return list<array{feature: string, model: string, inputTokens: int, outputTokens: int, costUsd: float, durationMs: int, content: string}>
     */
    public function calls(): array
    {
        return $this->calls;
    }
}
