<?php

declare(strict_types=1);

namespace App\Command;

use App\AI\Exception\LlmUnavailableException;
use App\AI\LlmClient;
use App\AI\LlmMessage;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:ai:ping', description: 'Send a test prompt to the configured LLM')]
final readonly class AiPingCommand
{
    public function __construct(private LlmClient $llm)
    {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        try {
            $response = $this->llm->complete(
                'ping',
                [LlmMessage::user('Réponds uniquement avec un objet JSON {"ok": true}.')],
                ['type' => 'object', 'properties' => ['ok' => ['type' => 'boolean']], 'required' => ['ok'], 'additionalProperties' => false],
            );
        } catch (LlmUnavailableException $e) {
            $io->error($e->getMessage());

            return Command::FAILURE;
        }

        $io->success(\sprintf('%s → %s (%d in / %d out tokens)', $response->model, $response->content, $response->inputTokens, $response->outputTokens));

        return Command::SUCCESS;
    }
}
