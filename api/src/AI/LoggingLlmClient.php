<?php

declare(strict_types=1);

namespace App\AI;

use App\AI\Exception\LlmUnavailableException;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\AsDecorator;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\DependencyInjection\Attribute\AutowireDecorated;

/**
 * Logs metadata of every LLM call (never the content).
 */
#[AsDecorator(OpenAiCompatibleLlmClient::class)]
final readonly class LoggingLlmClient implements LlmClient
{
    /**
     * @param array<string, array{input: float, output: float}> $prices USD per million tokens
     */
    public function __construct(
        #[AutowireDecorated]
        private LlmClient $inner,
        #[Autowire(service: 'monolog.logger.ai')]
        private LoggerInterface $logger,
        #[Autowire(param: 'app.ai.prices')]
        private array $prices,
        private LlmUsage $usage = new LlmUsage(),
    ) {
    }

    public function complete(string $feature, array $messages, ?array $jsonSchema = null): LlmResponse
    {
        $start = hrtime(true);

        try {
            $response = $this->inner->complete($feature, $messages, $jsonSchema);
        } catch (LlmUnavailableException $e) {
            $this->logger->warning('LLM call failed', [
                'feature' => $feature,
                'duration_ms' => $this->elapsedMs($start),
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }

        $cost = $this->cost($response);
        $durationMs = $this->elapsedMs($start);
        $this->usage->record($feature, $response, $cost, $durationMs);

        $this->logger->info('LLM call', [
            'feature' => $feature,
            'model' => $response->model,
            'input_tokens' => $response->inputTokens,
            'output_tokens' => $response->outputTokens,
            'cost_usd' => $cost,
            'duration_ms' => $durationMs,
        ]);

        return $response;
    }

    private function cost(LlmResponse $response): float
    {
        $price = $this->prices[$response->model] ?? ['input' => 0.0, 'output' => 0.0];

        return round(
            ($response->inputTokens * $price['input'] + $response->outputTokens * $price['output']) / 1_000_000,
            6,
        );
    }

    private function elapsedMs(int|float $start): int
    {
        return (int) ((hrtime(true) - $start) / 1_000_000);
    }
}
