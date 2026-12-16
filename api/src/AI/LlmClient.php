<?php

declare(strict_types=1);

namespace App\AI;

use App\AI\Exception\LlmUnavailableException;

interface LlmClient
{
    /**
     * @param string                    $feature    usage name for logs and limits (e.g. "invoice_extraction")
     * @param list<LlmMessage>          $messages
     * @param array<string, mixed>|null $jsonSchema expected output schema, null for free text
     *
     * @throws LlmUnavailableException
     */
    public function complete(string $feature, array $messages, ?array $jsonSchema = null): LlmResponse;
}
