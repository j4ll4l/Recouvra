<?php

declare(strict_types=1);

namespace App\AI\Exception;

final class LlmUnavailableException extends \RuntimeException
{
    public static function timeout(string $feature, ?\Throwable $previous = null): self
    {
        return new self(\sprintf('AI service timed out (%s).', $feature), 0, $previous);
    }

    public static function failed(string $feature, string $reason, ?\Throwable $previous = null): self
    {
        return new self(\sprintf('AI service failed (%s): %s', $feature, $reason), 0, $previous);
    }
}
