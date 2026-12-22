<?php

namespace App\Tests\Unit\Reminder\Application;

use App\Reminder\Application\DraftGuard;
use App\Reminder\Application\Port\ReminderDraftWriter;
use App\Reminder\Application\ProposeReminderDraft;
use App\Reminder\Application\RemindableInvoice;
use App\Reminder\Application\ReminderDraft;
use App\Reminder\Application\ReminderDraftUnavailable;
use App\Reminder\Application\ReminderRenderer;
use App\Reminder\Domain\InvoiceSnapshot;
use App\Reminder\Domain\LatePenaltyCalculator;
use App\Reminder\Domain\SendMode;
use App\Reminder\Domain\Step;
use App\Reminder\Domain\Tone;
use PHPUnit\Framework\TestCase;

/**
 * F-2026-0004, Bâtiment Rhône SAS, 2 400,00 € dus, échéance 15/11/2026, rédigée le 22/12/2026.
 */
final class ProposeReminderDraftTest extends TestCase
{
    public function testUsesTheAiTextWhenEveryValueIsKnown(): void
    {
        $draft = $this->draft(Tone::Firm, $this->writer('Facture F-2026-0004', 'Il reste 2 400,00 € à régler depuis le 15/11/2026.'));

        self::assertFalse($draft->fallback);
        self::assertSame('Il reste 2 400,00 € à régler depuis le 15/11/2026.', $draft->body);
    }

    public function testInventedAmountIsRejectedForTheStepTemplate(): void
    {
        $draft = $this->draft(Tone::Firm, $this->writer('Facture F-2026-0004', 'Il reste 2 500,00 € à régler.'));

        self::assertTrue($draft->fallback);
        self::assertSame('La facture F-2026-0004 reste impayée.', $draft->body);
    }

    public function testInventedDateIsRejected(): void
    {
        $draft = $this->draft(Tone::Firm, $this->writer('Relance', 'Merci de payer avant le 31/12/2026.'));

        self::assertTrue($draft->fallback);
    }

    public function testProviderDownGivesTheStepTemplate(): void
    {
        $writer = new class implements ReminderDraftWriter {
            public function write(Tone $tone, array $facts, bool $shorter): array
            {
                throw new ReminderDraftUnavailable('down');
            }
        };

        $draft = $this->draft(Tone::Courteous, $writer);

        self::assertTrue($draft->fallback);
        self::assertSame('Facture F-2026-0004', $draft->subject);
    }

    public function testFormalNoticeGetsTheLegalBlockWrittenByTheCode(): void
    {
        $draft = $this->draft(Tone::FormalNotice, $this->writer('Mise en demeure', 'Malgré nos relances, 2 400,00 € restent dus.'));

        self::assertFalse($draft->fallback);
        self::assertStringContainsString('article L441-10', $draft->body);
        self::assertStringContainsString('8 jours', $draft->body);
        self::assertStringContainsString('40,00', $draft->body);
    }

    public function testPenaltiesAreNeverGivenToTheAiAndAreRejectedIfWritten(): void
    {
        $received = [];
        $writer = new class($received) implements ReminderDraftWriter {
            /** @param array<string, string> $received */
            public function __construct(private array &$received)
            {
            }

            public function write(Tone $tone, array $facts, bool $shorter): array
            {
                $this->received = $facts;

                return ['subject' => 'Relance', 'body' => 'Une indemnité de 40,00 € sera ajoutée.'];
            }
        };

        $draft = $this->draft(Tone::Firm, $writer);

        self::assertArrayNotHasKey('penalites', $received);
        self::assertArrayNotHasKey('indemnite', $received);
        self::assertArrayNotHasKey('total_exigible', $received);
        self::assertTrue($draft->fallback, 'an amount the AI was not given is rejected');
    }

    public function testGuardAcceptsAmountsWrittenDifferently(): void
    {
        self::assertSame([], DraftGuard::inventedValues('Total : 2400 €, indemnité 40 €', [
            'montant_du' => "2\u{00A0}400,00\u{00A0}€",
            'indemnite' => "40,00\u{00A0}€",
        ]));
    }

    private function draft(Tone $tone, ReminderDraftWriter $writer): ReminderDraft
    {
        $calculator = new LatePenaltyCalculator();
        $useCase = new ProposeReminderDraft($writer, $calculator, new ReminderRenderer($calculator));

        $invoice = new RemindableInvoice(
            new InvoiceSnapshot(4, 'reminded', new \DateTimeImmutable('2026-11-15'), 240000, true, false, [1]),
            'F-2026-0004',
            'Bâtiment Rhône SAS',
            'Plomberie Martin',
        );
        $step = new Step(2, 15, $tone, SendMode::Auto, 'Facture {numero}', 'La facture {numero} reste impayée.');

        return $useCase($invoice, $step, new \DateTimeImmutable('2026-12-22'));
    }

    private function writer(string $subject, string $body): ReminderDraftWriter
    {
        return new class($subject, $body) implements ReminderDraftWriter {
            public function __construct(private string $subject, private string $body)
            {
            }

            public function write(Tone $tone, array $facts, bool $shorter): array
            {
                return ['subject' => $this->subject, 'body' => $this->body];
            }
        };
    }
}
