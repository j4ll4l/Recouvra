<?php

declare(strict_types=1);

namespace App\AI;

final readonly class LlmResponse
{
    public function __construct(
        public string $content,
        public string $model,
        public int $inputTokens,
        public int $outputTokens,
    ) {
    }

    /**
     * @return array<mixed>
     */
    public function json(): array
    {
        $data = json_decode($this->content, true, 512, \JSON_THROW_ON_ERROR);

        if (!\is_array($data)) {
            throw new \JsonException('LLM response is not a JSON object.');
        }

        return $data;
    }
}
