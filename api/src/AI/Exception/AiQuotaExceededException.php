<?php

declare(strict_types=1);

namespace App\AI\Exception;

final class AiQuotaExceededException extends \RuntimeException
{
    public function __construct(public readonly \DateTimeImmutable $retryAfter)
    {
        parent::__construct('Daily AI quota reached for this company.');
    }
}
