<?php

namespace App\Reminder\Application;

use App\Reminder\Application\Port\ReminderDraftWriter;
use App\Reminder\Domain\ClientType;
use App\Reminder\Domain\LatePenaltyCalculator;
use App\Reminder\Domain\Step;
use App\Reminder\Domain\Tone;

/**
 * Propose un brouillon de relance rédigé par l'IA.
 * Valeur inventée ou IA indisponible → modèle de l'étape (fallback: true).
 * Mise en demeure → bloc légal ajouté par le code.
 */
final class ProposeReminderDraft
{
    public function __construct(
        private readonly ReminderDraftWriter $writer,
        private readonly LatePenaltyCalculator $penalties,
        private readonly ReminderRenderer $renderer,
    ) {
    }

    public function __invoke(RemindableInvoice $invoice, Step $step, \DateTimeImmutable $today, bool $shorter = false): ReminderDraft
    {
        $penalty = $this->penalties->compute(
            $invoice->snapshot->remainingCents,
            $invoice->snapshot->dueAt,
            $today,
            ClientType::Professional,
        );
        $facts = ReminderVariables::for($invoice, $today, $penalty) + [
            'relances_deja_envoyees' => (string) \count($invoice->snapshot->sentStepIds),
        ];

        try {
            $draft = $this->writer->write($step->tone, $facts, $shorter);

            if ([] === DraftGuard::inventedValues($draft['subject']."\n".$draft['body'], $facts)) {
                $body = Tone::FormalNotice === $step->tone
                    ? $draft['body']."\n\n".LegalNotice::text($facts, $penalty->rate)
                    : $draft['body'];

                return new ReminderDraft($draft['subject'], $body, false);
            }
        } catch (ReminderDraftUnavailable) {
            // On passe au modèle de l'étape
        }

        $text = $this->renderer->render($invoice, $step->subject, $step->body, $today);

        return new ReminderDraft($text['subject'], $text['body'], true);
    }
}
