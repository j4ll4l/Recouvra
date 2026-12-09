<?php

namespace App\Tests\Unit\Reminder\Application;

use App\Reminder\Application\PreparationReport;
use App\Reminder\Application\PrepareDueReminders;
use App\Reminder\Application\RemindableInvoice;
use App\Reminder\Application\ReminderRenderer;
use App\Reminder\Domain\InvoiceSnapshot;
use App\Reminder\Domain\LatePenaltyCalculator;
use App\Reminder\Domain\NextReminderPolicy;
use App\Reminder\Domain\ReminderStatus;
use App\Reminder\Domain\Scenario;
use App\Reminder\Domain\SendMode;
use App\Reminder\Domain\SkipReason;
use App\Reminder\Domain\Step;
use App\Reminder\Domain\Tone;
use PHPUnit\Framework\TestCase;

/**
 * Facture F-2026-0003 : 2 400 € TTC, échue le 6 décembre 2026, client Bâtiment Rhône SAS.
 */
final class PrepareDueRemindersTest extends TestCase
{
    private const NBSP = "\u{00A0}";

    public function testPreparesCourteousReminderWithRenderedText(): void
    {
        $store = new InMemoryReminderStore([$this->invoice()], $this->scenario());

        $report = $this->prepare($store, '2026-12-09');

        self::assertCount(1, $store->saved);
        $reminder = $store->saved[0];
        self::assertSame(1, $reminder->stepId);
        self::assertSame(ReminderStatus::Scheduled, $reminder->status);
        self::assertSame('Facture F-2026-0003 : rappel', $reminder->subject);
        self::assertSame(
            'Bonjour Bâtiment Rhône SAS, sauf erreur, la facture F-2026-0003 de 2'.self::NBSP.'400,00'.self::NBSP.'€, '
            .'échue le 06/12/2026, reste impayée depuis 3 jours. Martin BTP',
            $reminder->body,
        );
        self::assertSame([$reminder], $report->planned);
    }

    public function testRunningTwiceTheSameDayPreparesNothingMore(): void
    {
        $store = new InMemoryReminderStore([$this->invoice()], $this->scenario());

        $this->prepare($store, '2026-12-09');
        $second = $this->prepare($store, '2026-12-09');

        self::assertCount(1, $store->saved);
        self::assertSame([], $second->planned);
        self::assertSame([3 => SkipReason::NothingDue], $second->skipped);
    }

    public function testFormalNoticeAwaitsValidationWithPenalties(): void
    {
        $store = new InMemoryReminderStore([$this->invoice(sent: [1, 2])], $this->scenario());

        $this->prepare($store, '2027-01-05');

        $reminder = $store->saved[0];
        self::assertSame(ReminderStatus::AwaitingValidation, $reminder->status);
        self::assertSame(
            'Pénalités : 24,46'.self::NBSP.'€. Indemnité : 40,00'.self::NBSP.'€. '
            .'Total exigible : 2'.self::NBSP.'464,46'.self::NBSP.'€.',
            $reminder->body,
        );
    }

    public function testSkippedInvoicesAreReportedWithTheirReason(): void
    {
        $store = new InMemoryReminderStore([
            $this->invoice(id: 3),
            $this->invoice(id: 4, hasEmail: false),
            $this->invoice(id: 5, remainingCents: 0),
        ], $this->scenario());

        $report = $this->prepare($store, '2026-12-09');

        self::assertCount(1, $report->planned);
        self::assertSame([4 => SkipReason::NoEmail, 5 => SkipReason::NothingLeftToPay], $report->skipped);
    }

    public function testNothingIsPreparedWithoutScenario(): void
    {
        $store = new InMemoryReminderStore([$this->invoice()], null);

        $report = $this->prepare($store, '2026-12-09');

        self::assertSame([], $store->saved);
        self::assertSame([], $report->planned);
    }

    private function prepare(InMemoryReminderStore $store, string $on): PreparationReport
    {
        $useCase = new PrepareDueReminders($store, $store, $store, new NextReminderPolicy(), new ReminderRenderer(new LatePenaltyCalculator()));

        return $useCase(1, new \DateTimeImmutable($on));
    }

    private function scenario(): Scenario
    {
        return new Scenario([
            new Step(1, 3, Tone::Courteous, SendMode::Auto,
                'Facture {numero} : rappel',
                'Bonjour {client}, sauf erreur, la facture {numero} de {montant_du}, échue le {echeance}, '
                .'reste impayée depuis {jours_retard} jours. {entreprise}',
            ),
            new Step(2, 15, Tone::Firm, SendMode::Auto, 'Facture {numero} : relance', 'Texte ferme'),
            new Step(3, 30, Tone::FormalNotice, SendMode::AfterValidation,
                'Mise en demeure : facture {numero}',
                'Pénalités : {penalites}. Indemnité : {indemnite}. Total exigible : {total_exigible}.',
            ),
        ]);
    }

    /**
     * @param list<int> $sent
     */
    private function invoice(int $id = 3, bool $hasEmail = true, int $remainingCents = 240000, array $sent = []): RemindableInvoice
    {
        return new RemindableInvoice(
            new InvoiceSnapshot(
                invoiceId: $id,
                status: 'overdue',
                dueAt: new \DateTimeImmutable('2026-12-06'),
                remainingCents: $remainingCents,
                clientHasEmail: $hasEmail,
                remindersSuspended: false,
                sentStepIds: $sent,
            ),
            'F-2026-0003',
            'Bâtiment Rhône SAS',
            'Martin BTP',
        );
    }
}
