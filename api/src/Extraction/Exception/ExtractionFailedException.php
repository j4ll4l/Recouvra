<?php

declare(strict_types=1);

namespace App\Extraction\Exception;

final class ExtractionFailedException extends \RuntimeException
{
    public function __construct(public readonly string $reason, string $message, ?\Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }

    public static function invalidAiResponse(?\Throwable $previous = null): self
    {
        return new self('invalid_ai_response', 'The AI response is not the expected JSON.', $previous);
    }
}
