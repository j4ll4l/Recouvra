<?php

declare(strict_types=1);

namespace App\Tests\Unit\AI;

use App\AI\Exception\LlmUnavailableException;
use App\AI\FakeLlmClient;
use App\AI\LlmMessage;
use PHPUnit\Framework\TestCase;

final class FakeLlmClientTest extends TestCase
{
    public function testReturnsQueuedResponseAndRecordsCall(): void
    {
        $llm = new FakeLlmClient();
        $llm->willReturn('{"ok": true}');

        $response = $llm->complete('test', [LlmMessage::user('Bonjour')], ['type' => 'object']);

        self::assertSame(['ok' => true], $response->json());
        self::assertCount(1, $llm->calls());
        self::assertSame('test', $llm->calls()[0]['feature']);
    }

    public function testThrowsQueuedError(): void
    {
        $llm = new FakeLlmClient();
        $llm->willThrow(LlmUnavailableException::timeout('test'));

        $this->expectException(LlmUnavailableException::class);
        $llm->complete('test', [LlmMessage::user('Bonjour')]);
    }

    public function testThrowsWhenNothingQueued(): void
    {
        $this->expectException(LlmUnavailableException::class);
        (new FakeLlmClient())->complete('test', [LlmMessage::user('Bonjour')]);
    }
}
