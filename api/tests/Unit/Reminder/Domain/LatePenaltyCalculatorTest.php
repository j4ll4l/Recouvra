<?php

namespace App\Tests\Unit\Reminder\Domain;

use App\Reminder\Domain\ClientType;
use App\Reminder\Domain\Days;
use App\Reminder\Domain\LatePenalty;
use App\Reminder\Domain\LatePenaltyCalculator;
use PHPUnit\Framework\TestCase;

/**
 * Mêmes cas et mêmes chiffres que front/tests/unit/penalties.test.ts.
 */
final class LatePenaltyCalculatorTest extends TestCase
{
    public function testDaysBetweenCountsCalendarDays(): void
    {
        self::assertSame(42, Days::between(new \DateTimeImmutable('2026-10-13'), new \DateTimeImmutable('2026-11-24')));
        self::assertSame(-4, Days::between(new \DateTimeImmutable('2026-11-24'), new \DateTimeImmutable('2026-11-20')));
        self::assertSame(2, Days::between(new \DateTimeImmutable('2026-10-24'), new \DateTimeImmutable('2026-10-26'))); // heure d'hiver
    }

    public function testProfessionalAtDefaultRate(): void
    {
        $result = $this->compute(ClientType::Professional);

        self::assertEquals(new LatePenalty(
            days: 42,
            rate: 12.4,
            penaltyCents: 10273,
            indemnityCents: 4000,
            totalCents: 734273,
            belowMinimum: false,
        ), $result);
    }

    public function testContractRateAboveMinimumIsApplied(): void
    {
        $result = $this->compute(ClientType::Professional, contractRate: 15.0);

        self::assertSame(15.0, $result->rate);
        self::assertSame(12427, $result->penaltyCents);
    }

    public function testContractRateBelowMinimumIsReplacedByMinimum(): void
    {
        $result = $this->compute(ClientType::Professional, contractRate: 5.0);

        self::assertSame(LatePenaltyCalculator::MINIMUM_RATE, $result->rate);
        self::assertTrue($result->belowMinimum);
        self::assertSame(6835, $result->penaltyCents);
    }

    public function testNothingIsDueWhenPaidBeforeDueDate(): void
    {
        $result = $this->compute(ClientType::Professional, paidAt: '2026-10-01');

        self::assertSame(0, $result->days);
        self::assertSame(0, $result->penaltyCents);
        self::assertSame(0, $result->indemnityCents);
        self::assertSame(720000, $result->totalCents);
    }

    public function testConsumerInterestStartsAtFormalNoticeWithoutIndemnity(): void
    {
        $result = $this->compute(ClientType::Consumer, formalNoticeAt: '2026-11-10');

        self::assertSame(14, $result->days);
        self::assertSame(2.75, $result->rate);
        self::assertSame(759, $result->penaltyCents);
        self::assertSame(0, $result->indemnityCents);
    }

    public function testConsumerOwesNothingBeforeFormalNotice(): void
    {
        $result = $this->compute(ClientType::Consumer);

        self::assertSame(0, $result->days);
        self::assertSame(720000, $result->totalCents);
    }

    /**
     * 7 200 € TTC, échue le 13 octobre 2026, payée le 24 novembre 2026 sauf indication contraire.
     */
    private function compute(
        ClientType $clientType,
        string $paidAt = '2026-11-24',
        ?float $contractRate = null,
        ?string $formalNoticeAt = null,
    ): LatePenalty {
        return (new LatePenaltyCalculator())->compute(
            amountCents: 720000,
            dueAt: new \DateTimeImmutable('2026-10-13'),
            paidAt: new \DateTimeImmutable($paidAt),
            clientType: $clientType,
            contractRate: $contractRate,
            formalNoticeAt: null !== $formalNoticeAt ? new \DateTimeImmutable($formalNoticeAt) : null,
        );
    }
}
