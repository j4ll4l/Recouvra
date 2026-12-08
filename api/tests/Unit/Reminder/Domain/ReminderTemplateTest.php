<?php

namespace App\Tests\Unit\Reminder\Domain;

use App\Reminder\Domain\ReminderTemplate;
use PHPUnit\Framework\TestCase;

final class ReminderTemplateTest extends TestCase
{
    public function testReplacesVariables(): void
    {
        $text = ReminderTemplate::render(
            'Facture {numero} de {montant_du}, échue le {echeance}.',
            ['numero' => 'F-2026-0003', 'montant_du' => '2 400,00 €', 'echeance' => '06/12/2026'],
        );

        self::assertSame('Facture F-2026-0003 de 2 400,00 €, échue le 06/12/2026.', $text);
    }

    public function testValueContainingAVariableIsNotReplacedAgain(): void
    {
        $text = ReminderTemplate::render('Bonjour {client}, facture {numero}', [
            'client' => 'Société {numero}',
            'numero' => 'F-2026-0003',
        ]);

        self::assertSame('Bonjour Société {numero}, facture F-2026-0003', $text);
    }

    public function testDetectsUnknownVariables(): void
    {
        self::assertSame(['montant'], ReminderTemplate::unknownVariables('Facture {numero} de {montant}'));
        self::assertSame([], ReminderTemplate::unknownVariables('Facture {numero} de {montant_du}'));
    }
}
