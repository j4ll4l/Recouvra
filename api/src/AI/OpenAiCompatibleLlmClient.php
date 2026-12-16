<?php

declare(strict_types=1);

namespace App\AI;

use App\AI\Exception\LlmUnavailableException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\Exception\DecodingExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\HttpExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\TimeoutExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Works with any OpenAI-compatible API: Ollama (dev), Mistral (prod).
 */
final readonly class OpenAiCompatibleLlmClient implements LlmClient
{
    public function __construct(
        private HttpClientInterface $llmClient,
        #[Autowire('%env(LLM_MODEL)%')]
        private string $model,
    ) {
    }

    public function complete(string $feature, array $messages, ?array $jsonSchema = null): LlmResponse
    {
        $payload = [
            'model' => $this->model,
            'temperature' => 0,
            'messages' => array_map(
                static fn (LlmMessage $m): array => ['role' => $m->role, 'content' => $m->content],
                $messages,
            ),
        ];

        if (null !== $jsonSchema) {
            $payload['response_format'] = [
                'type' => 'json_schema',
                'json_schema' => ['name' => $feature, 'schema' => $jsonSchema, 'strict' => true],
            ];
        }

        try {
            $data = $this->llmClient->request('POST', 'chat/completions', ['json' => $payload])->toArray();
        } catch (TimeoutExceptionInterface $e) {
            throw LlmUnavailableException::timeout($feature, $e);
        } catch (HttpExceptionInterface $e) {
            throw LlmUnavailableException::failed($feature, 'HTTP '.$e->getResponse()->getStatusCode(), $e);
        } catch (TransportExceptionInterface $e) {
            throw LlmUnavailableException::failed($feature, 'network error', $e);
        } catch (DecodingExceptionInterface $e) {
            throw LlmUnavailableException::failed($feature, 'invalid JSON from provider', $e);
        }

        $content = $data['choices'][0]['message']['content'] ?? null;

        if (!\is_string($content)) {
            throw LlmUnavailableException::failed($feature, 'empty response');
        }

        return new LlmResponse(
            $content,
            \is_string($data['model'] ?? null) ? $data['model'] : $this->model,
            (int) ($data['usage']['prompt_tokens'] ?? 0),
            (int) ($data['usage']['completion_tokens'] ?? 0),
        );
    }
}
