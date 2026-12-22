<?php

namespace App\Reminder\Application;

/**
 * Mentions de la mise en demeure, écrites par le code et jamais par l'IA (art. L441-10 du Code de commerce).
 */
final class LegalNotice
{
    /**
     * @param array<string, string> $facts
     */
    public static function text(array $facts, float $rate): string
    {
        return \sprintf(
            'En application de l’article L441-10 du Code de commerce, des pénalités de retard au taux annuel de %s %% sont exigibles, soit %s, '
            ."ainsi qu’une indemnité forfaitaire pour frais de recouvrement de %s. Le montant total exigible s’élève à %s.\n\n"
            .'À défaut de règlement dans un délai de 8 jours à compter de la réception de la présente mise en demeure, '
            .'nous engagerons sans autre avis les procédures de recouvrement.',
            number_format($rate, 2, ',', ' '),
            $facts['penalites'],
            $facts['indemnite'],
            $facts['total_exigible'],
        );
    }
}
