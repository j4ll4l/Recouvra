<?php

declare(strict_types=1);

namespace App\Tests\Unit\AI;

use App\AI\Exception\LlmUnavailableException;
use App\AI\LlmMessage;
use App\AI\OpenAiCompatibleLlmClient;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Component\HttpClient\Response\MockResponse;

final class OpenAiCompatibleLlmClientTest extends TestCase
{
    public function testParsesContentAndTokens(): void
    {
        $http = new MockHttpClient(new JsonMockResponse([
            'model' => 'qwen2.5:3b',
            'choices' => [['message' => ['content' => '{"ok": true}']]],
            'usage' => ['prompt_tokens' => 12, 'completion_tokens' => 4],
        ]), 'http://llm.test/v1/');

        $response = (new OpenAiCompatibleLlmClient($http, 'qwen2.5:3b'))
            ->complete('test', [LlmMessage::user('Bonjour')]);

        self::assertSame(['ok' => true], $response->json());
        self::assertSame(12, $response->inputTokens);
        self::assertSame(4, $response->outputTokens);
    }

    public function testNetworkFailureBecomesBusinessError(): void
    {
        $http = new MockHttpClient(new MockResponse('', ['error' => 'Idle timeout reached']), 'http://llm.test/v1/');

        $this->expectException(LlmUnavailableException::class);
        (new OpenAiCompatibleLlmClient($http, 'qwen2.5:3b'))->complete('test', [LlmMessage::user('Bonjour')]);
    }

    public function testServerErrorBecomesBusinessError(): void
    {
        $http = new MockHttpClient(new MockResponse('', ['http_code' => 503]), 'http://llm.test/v1/');

        $this->expectException(LlmUnavailableException::class);
        $this->expectExceptionMessage('HTTP 503');
        (new OpenAiCompatibleLlmClient($http, 'qwen2.5:3b'))->complete('test', [LlmMessage::user('Bonjour')]);
    }
}
