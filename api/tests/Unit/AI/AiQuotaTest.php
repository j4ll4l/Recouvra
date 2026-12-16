<?php

declare(strict_types=1);

namespace App\Tests\Unit\AI;

use App\AI\AiQuota;
use App\AI\Exception\AiQuotaExceededException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\RateLimiter\Storage\InMemoryStorage;

final class AiQuotaTest extends TestCase
{
    private AiQuota $quota;

    protected function setUp(): void
    {
        $this->quota = new AiQuota(new RateLimiterFactory(
            ['id' => 'ai_daily', 'policy' => 'fixed_window', 'limit' => 2, 'interval' => '1 day'],
            new InMemoryStorage(),
        ));
    }

    public function testBlocksAfterDailyLimit(): void
    {
        $this->quota->consume('company-a');
        $this->quota->consume('company-a');

        $this->expectException(AiQuotaExceededException::class);
        $this->quota->consume('company-a');
    }

    public function testEachCompanyHasItsOwnBudget(): void
    {
        $this->quota->consume('company-a');
        $this->quota->consume('company-a');

        $this->quota->consume('company-b');
        $this->addToAssertionCount(1);
    }
}
