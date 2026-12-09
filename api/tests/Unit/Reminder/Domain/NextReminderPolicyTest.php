<?php

namespace App\Tests\Unit\Reminder\Domain;

use App\Reminder\Domain\Decision;
use App\Reminder\Domain\InvoiceSnapshot;
use App\Reminder\Domain\NextReminderPolicy;
use App\Reminder\Domain\Scenario;
use App\Reminder\Domain\SendMode;
use App\Reminder\Domain\SkipReason;
use App\Reminder\Domain\Step;
use App\Reminder\Domain\Tone;
use App\Reminder\Domain\UpcomingReminder;
use PHPUnit\Framework\TestCase;

/**
 * Facture F-2026-0003 : échéance le 6 décembre 2026, scénario J+3 / J+15 / J+30.
 */
final class NextReminderPolicyTest extends TestCase
{
    private const COURTEOUS = 1; // J+3
    private const FIRM = 2;      // J+15
    private const FORMAL = 3;    // J+30, après validation

    public function testNothingIsDueBeforeFirstStep(): void
    {
        $this->assertSkipped(SkipReason::NothingDue, $this->decide(on: '2026-12-08'));
    }

    public function testCourteousReminderIsDueAtDay3(): void
    {
        $this->assertSends(self::COURTEOUS, $this->decide(on: '2026-12-09'));
    }

    public function testSentStepIsNeverSentTwice(): void
    {
        $this->assertSkipped(SkipReason::NothingDue, $this->decide(on: '2026-12-09', sent: [self::COURTEOUS]));
    }

    public function testFirmReminderIsDueAtDay15(): void
    {
        $this->assertSends(self::FIRM, $this->decide(on: '2026-12-21', sent: [self::COURTEOUS]));
    }

    public function testOnlyMostAdvancedStepIsSentWhenSeveralAreDue(): void
    {
        $this->assertSends(self::FIRM, $this->decide(on: '2026-12-21'));
    }

    public function testFormalNoticeWaitsForValidation(): void
    {
        $decision = $this->decide(on: '2027-01-05', sent: [self::COURTEOUS, self::FIRM]);

        $this->assertSends(self::FORMAL, $decision);
        self::assertSame(SendMode::AfterValidation, $decision->step?->sendMode);
    }

    public function testEarlierStepIsNeverSentAfterALaterOne(): void
    {
        // J+15 est partie mais pas J+3 : le 21 décembre, on ne revient pas en arrière
        $this->assertSkipped(SkipReason::NothingDue, $this->decide(on: '2026-12-21', sent: [self::FIRM]));
    }

    public function testOnlyOverdueOrRemindedInvoicesAreReminded(): void
    {
        foreach (['issued', 'paid', 'disputed', 'written_off'] as $status) {
            $this->assertSkipped(SkipReason::NotRemindable, $this->decide(on: '2026-12-09', status: $status));
        }
        $this->assertSends(self::FIRM, $this->decide(on: '2026-12-21', status: 'reminded', sent: [self::COURTEOUS]));
    }

    public function testNothingIsSentWhenNothingIsLeftToPay(): void
    {
        $this->assertSkipped(SkipReason::NothingLeftToPay, $this->decide(on: '2026-12-09', remainingCents: 0));
    }

    public function testNothingIsSentWhenRemindersAreSuspended(): void
    {
        $this->assertSkipped(SkipReason::Suspended, $this->decide(on: '2026-12-09', suspended: true));
    }

    public function testMissingEmailIsReportedOnlyWhenAStepIsDue(): void
    {
        $this->assertSkipped(SkipReason::NoEmail, $this->decide(on: '2026-12-09', hasEmail: false));
        $this->assertSkipped(SkipReason::NothingDue, $this->decide(on: '2026-12-08', hasEmail: false));
    }

    public function testScenarioSortsStepsByDelay(): void
    {
        $scenario = new Scenario([
            new Step(self::FORMAL, 30, Tone::FormalNotice, SendMode::AfterValidation, 'Objet', 'Texte'),
            new Step(self::COURTEOUS, 3, Tone::Courteous, SendMode::Auto, 'Objet', 'Texte'),
        ]);

        self::assertSame([3, 30], array_map(static fn (Step $s): int => $s->delayDays, $scenario->steps));
    }

    /**
     * @param list<int> $sent
     */
    private function decide(
        string $on,
        string $status = 'overdue',
        int $remainingCents = 240000,
        bool $hasEmail = true,
        bool $suspended = false,
        array $sent = [],
    ): Decision {
        $invoice = new InvoiceSnapshot(
            invoiceId: 3,
            status: $status,
            dueAt: new \DateTimeImmutable('2026-12-06'),
            remainingCents: $remainingCents,
            clientHasEmail: $hasEmail,
            remindersSuspended: $suspended,
            sentStepIds: $sent,
        );

        $scenario = new Scenario([
            new Step(self::COURTEOUS, 3, Tone::Courteous, SendMode::Auto, 'Objet', 'Texte'),
            new Step(self::FIRM, 15, Tone::Firm, SendMode::Auto, 'Objet', 'Texte'),
            new Step(self::FORMAL, 30, Tone::FormalNotice, SendMode::AfterValidation, 'Objet', 'Texte'),
        ]);

        return (new NextReminderPolicy())->decide($invoice, $scenario, new \DateTimeImmutable($on));
    }

    /**
     * @param list<int> $sent
     */
    private function upcoming(string $on, string $status = 'overdue', bool $suspended = false, array $sent = []): ?UpcomingReminder
    {
        $invoice = new InvoiceSnapshot(
            invoiceId: 3,
            status: $status,
            dueAt: new \DateTimeImmutable('2026-12-06'),
            remainingCents: 240000,
            clientHasEmail: true,
            remindersSuspended: $suspended,
            sentStepIds: $sent,
        );

        $scenario = new Scenario([
            new Step(self::COURTEOUS, 3, Tone::Courteous, SendMode::Auto, 'Objet', 'Texte'),
            new Step(self::FIRM, 15, Tone::Firm, SendMode::Auto, 'Objet', 'Texte'),
            new Step(self::FORMAL, 30, Tone::FormalNotice, SendMode::AfterValidation, 'Objet', 'Texte'),
        ]);

        return (new NextReminderPolicy())->upcoming($invoice, $scenario, new \DateTimeImmutable($on));
    }

    public function testUpcomingForIssuedInvoiceIsFirstStepAfterDueDate(): void
    {
        $upcoming = $this->upcoming(on: '2026-12-01', status: 'issued');

        self::assertSame(self::COURTEOUS, $upcoming?->step->id);
        self::assertSame('2026-12-09', $upcoming?->date->format('Y-m-d'));
    }

    public function testUpcomingIsTodayWhenAStepIsDue(): void
    {
        self::assertSame('2026-12-09', $this->upcoming(on: '2026-12-09')?->date->format('Y-m-d'));
    }

    public function testUpcomingAfterCourteousIsFirmAtDay15(): void
    {
        $upcoming = $this->upcoming(on: '2026-12-10', sent: [self::COURTEOUS]);

        self::assertSame(self::FIRM, $upcoming?->step->id);
        self::assertSame('2026-12-21', $upcoming?->date->format('Y-m-d'));
    }

    public function testNoUpcomingReminderWhenAllStepsAreSent(): void
    {
        self::assertNull($this->upcoming(on: '2027-01-06', sent: [self::COURTEOUS, self::FIRM, self::FORMAL]));
    }

    public function testNoUpcomingReminderWhenSuspendedOrPaid(): void
    {
        self::assertNull($this->upcoming(on: '2026-12-10', suspended: true));
        self::assertNull($this->upcoming(on: '2026-12-10', status: 'paid'));
    }

    private function assertSends(int $stepId, Decision $decision): void
    {
        self::assertTrue($decision->shouldSend(), 'Une relance devait partir, raison : '.$decision->reason?->value);
        self::assertSame($stepId, $decision->step?->id);
    }

    private function assertSkipped(SkipReason $reason, Decision $decision): void
    {
        self::assertFalse($decision->shouldSend(), 'Aucune relance ne devait partir.');
        self::assertSame($reason, $decision->reason);
    }
}
