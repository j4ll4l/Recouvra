<?php

namespace App\Reminder\Domain;

/**
 * Pénalités de retard et indemnité forfaitaire (Code de commerce, art. L441-10 et D441-5).
 *
 * Même calcul que front/shared/utils/penalties.ts : toute modification se fait dans les deux fichiers.
 * Taux du 2d semestre 2026, à mettre à jour chaque 1er janvier et 1er juillet.
 */
final class LatePenaltyCalculator
{
    public const PERIOD = '2d semestre 2026';
    /** Taux par défaut entre professionnels : taux BCE (2,40 %) + 10 points */
    public const DEFAULT_RATE = 12.4;
    /** Minimum légal : 3 × le taux de l'intérêt légal (2,75 %) */
    public const MINIMUM_RATE = 8.25;
    /** Client particulier : taux de l'intérêt légal */
    public const CONSUMER_RATE = 2.75;
    /** Indemnité forfaitaire pour frais de recouvrement, par facture */
    public const INDEMNITY_CENTS = 4000;

    public function compute(
        int $amountCents,
        \DateTimeImmutable $dueAt,
        \DateTimeImmutable $paidAt,
        ClientType $clientType,
        ?float $contractRate = null,
        ?\DateTimeImmutable $formalNoticeAt = null,
    ): LatePenalty {
        $days = 0;
        $indemnityCents = 0;
        $belowMinimum = false;

        if (ClientType::Professional === $clientType) {
            $days = max(0, Days::between($dueAt, $paidAt));
            $rate = $contractRate ?? self::DEFAULT_RATE;
            if ($rate < self::MINIMUM_RATE) {
                $belowMinimum = true;
                $rate = self::MINIMUM_RATE;
            }
            $indemnityCents = $days > 0 ? self::INDEMNITY_CENTS : 0;
        } else {
            $rate = self::CONSUMER_RATE;
            if (null !== $formalNoticeAt) {
                // Les intérêts courent à partir de la mise en demeure, jamais avant l'échéance
                $start = Days::between($dueAt, $formalNoticeAt) > 0 ? $formalNoticeAt : $dueAt;
                $days = max(0, Days::between($start, $paidAt));
            }
        }

        // Même ordre d'opérations que le front ; un seul arrondi, à la fin
        $penaltyCents = (int) round($amountCents * $rate * $days / 36500);

        return new LatePenalty(
            days: $days,
            rate: $rate,
            penaltyCents: $penaltyCents,
            indemnityCents: $indemnityCents,
            totalCents: $amountCents + $penaltyCents + $indemnityCents,
            belowMinimum: $belowMinimum,
        );
    }
}
