<?php

declare(strict_types=1);

namespace App\AI;

use App\AI\Exception\AiQuotaExceededException;
use Symfony\Component\RateLimiter\RateLimiterFactory;

/**
 * Daily AI call budget per company. Call consume() right before an LLM call.
 */
final readonly class AiQuota
{
    public function __construct(private RateLimiterFactory $aiDailyLimiter)
    {
    }

    /**
     * @throws AiQuotaExceededException
     */
    public function consume(string $companyId): void
    {
        $limit = $this->aiDailyLimiter->create('company-'.$companyId)->consume();

        if (!$limit->isAccepted()) {
            throw new AiQuotaExceededException($limit->getRetryAfter());
        }
    }
}
