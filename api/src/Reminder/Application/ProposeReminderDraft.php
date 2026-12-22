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
    /** Never sent to the AI: an amount it does not know cannot be written, and the guard rejects it */
    private const array CODE_ONLY_FACTS = ['penalites', 'indemnite', 'total_exigible'];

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

        // Penalties stay out of the AI facts: written by the code only (legal block), never by the AI
        $aiFacts = array_diff_key($facts, array_flip(self::CODE_ONLY_FACTS));

        try {
            $draft = $this->writer->write($step->tone, $aiFacts, $shorter);

            if ([] === DraftGuard::inventedValues($draft['subject']."\n".$draft['body'], $aiFacts)) {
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
