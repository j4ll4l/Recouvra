<?php

declare(strict_types=1);

namespace App\AI;

use App\AI\Exception\LlmUnavailableException;
use App\Reminder\Application\Port\ReminderDraftWriter;
use App\Reminder\Application\ReminderDraftUnavailable;
use App\Reminder\Domain\Tone;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Writes a reminder draft with the LLM. The facts are sent as delimited data.
 * Guard, legal block and fallback are handled by ProposeReminderDraft.
 */
final readonly class LlmReminderDraftWriter implements ReminderDraftWriter
{
    public const string FEATURE = 'reminder_draft.v1';

    public function __construct(
        private LlmClient $llm,
        #[Autowire('%kernel.project_dir%/src/AI/Prompt/reminder_draft.v1.md')]
        private string $promptPath,
    ) {
    }

    public function write(Tone $tone, array $facts, bool $shorter): array
    {
        $request = \sprintf(
            "Ton demandé : %s\nLongueur : %s\n\n<facts>\n%s\n</facts>",
            $tone->value,
            $shorter ? 'court, 3 phrases au maximum' : 'normale, 5 à 8 phrases',
            json_encode($facts, \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE | \JSON_THROW_ON_ERROR),
        );

        try {
            $data = $this->llm->complete(self::FEATURE, [
                LlmMessage::system((string) file_get_contents($this->promptPath)),
                LlmMessage::user($request),
            ], self::schema())->json();
        } catch (LlmUnavailableException|\JsonException $e) {
            throw new ReminderDraftUnavailable($e->getMessage(), 0, $e);
        }

        $subject = \is_string($data['subject'] ?? null) ? trim($data['subject']) : '';
        $body = \is_string($data['body'] ?? null) ? trim($data['body']) : '';

        if ('' === $subject || '' === $body) {
            throw new ReminderDraftUnavailable('Empty draft.');
        }

        return ['subject' => $subject, 'body' => $body];
    }

    /**
     * @return array<string, mixed>
     */
    public static function schema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'subject' => ['type' => 'string'],
                'body' => ['type' => 'string'],
            ],
            'required' => ['subject', 'body'],
            'additionalProperties' => false,
        ];
    }
}
