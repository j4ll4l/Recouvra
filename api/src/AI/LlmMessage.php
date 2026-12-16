<?php

declare(strict_types=1);

namespace App\AI;

final readonly class LlmMessage
{
    private function __construct(
        public string $role,
        public string $content,
    ) {
    }

    public static function system(string $content): self
    {
        return new self('system', $content);
    }

    public static function user(string $content): self
    {
        return new self('user', $content);
    }
}
