<?php

declare(strict_types=1);

namespace App\Tests\Unit\AI;

use App\AI\Exception\LlmUnavailableException;
use App\AI\FakeLlmClient;
use App\AI\LlmClient;
use App\AI\LlmMessage;
use App\AI\LlmResponse;
use App\AI\LoggingLlmClient;
use Monolog\Handler\TestHandler;
use Monolog\Logger;
use PHPUnit\Framework\TestCase;

final class LoggingLlmClientTest extends TestCase
{
    public function testLogsMetadataAndCostButNeverContent(): void
    {
        $inner = new class implements LlmClient {
            public function complete(string $feature, array $messages, ?array $jsonSchema = null): LlmResponse
            {
                return new LlmResponse('SECRET ANSWER', 'mistral-small-latest', 1_000_000, 1_000_000);
            }
        };
        $handler = new TestHandler();
        $client = new LoggingLlmClient($inner, new Logger('ai', [$handler]), [
            'mistral-small-latest' => ['input' => 0.10, 'output' => 0.30],
        ]);

        $client->complete('test', [LlmMessage::user('SECRET PROMPT')]);

        $record = $handler->getRecords()[0];
        self::assertSame('LLM call', $record->message);
        self::assertSame(0.4, $record->context['cost_usd']);
        self::assertStringNotContainsString('SECRET', json_encode($record->context, \JSON_THROW_ON_ERROR));
    }

    public function testLogsFailureAndRethrows(): void
    {
        $inner = new FakeLlmClient();
        $inner->willThrow(LlmUnavailableException::timeout('test'));
        $handler = new TestHandler();
        $client = new LoggingLlmClient($inner, new Logger('ai', [$handler]), []);

        try {
            $client->complete('test', [LlmMessage::user('Bonjour')]);
            self::fail('Exception expected');
        } catch (LlmUnavailableException) {
        }

        self::assertTrue($handler->hasWarningThatContains('LLM call failed'));
    }
}
