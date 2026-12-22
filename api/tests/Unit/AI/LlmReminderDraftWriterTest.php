<?php

declare(strict_types=1);

namespace App\Tests\Unit\AI;

use App\AI\Exception\LlmUnavailableException;
use App\AI\FakeLlmClient;
use App\AI\LlmReminderDraftWriter;
use App\Reminder\Application\ReminderDraftUnavailable;
use App\Reminder\Domain\Tone;
use PHPUnit\Framework\TestCase;

final class LlmReminderDraftWriterTest extends TestCase
{
    private const array FACTS = [
        'client' => 'Bâtiment Rhône SAS',
        'numero' => 'F-2026-0004',
        'montant_du' => "2\u{00A0}400,00\u{00A0}€",
        'entreprise' => 'Plomberie Martin',
    ];

    private FakeLlmClient $llm;
    private LlmReminderDraftWriter $writer;

    protected function setUp(): void
    {
        $this->llm = new FakeLlmClient();
        $this->writer = new LlmReminderDraftWriter($this->llm, __DIR__.'/../../../src/AI/Prompt/reminder_draft.v1.md');
    }

    public function testReturnsSubjectAndBody(): void
    {
        $this->llm->willReturn('{"subject": "Facture F-2026-0004", "body": "Bonjour, il reste 2 400,00 € à régler."}');

        $draft = $this->writer->write(Tone::Firm, self::FACTS, false);

        self::assertSame('Facture F-2026-0004', $draft['subject']);
    }

    public function testFactsAreSentAsDelimitedDataWithToneAndLength(): void
    {
        $this->llm->willReturn('{"subject": "s", "body": "b"}');

        $this->writer->write(Tone::Courteous, self::FACTS, true);

        $request = $this->llm->calls()[0]['messages'][1]->content;
        self::assertStringContainsString('Ton demandé : courteous', $request);
        self::assertStringContainsString('3 phrases au maximum', $request);
        self::assertStringContainsString("<facts>\n{", $request);
        self::assertStringContainsString('Bâtiment Rhône SAS', $request);
    }

    public function testProviderDownBecomesDraftUnavailable(): void
    {
        $this->llm->willThrow(LlmUnavailableException::timeout(LlmReminderDraftWriter::FEATURE));

        $this->expectException(ReminderDraftUnavailable::class);
        $this->writer->write(Tone::Firm, self::FACTS, false);
    }

    public function testInvalidOrEmptyAnswerBecomesDraftUnavailable(): void
    {
        $this->llm->willReturn('{"subject": "", "body": "b"}');

        $this->expectException(ReminderDraftUnavailable::class);
        $this->writer->write(Tone::Firm, self::FACTS, false);
    }
}
