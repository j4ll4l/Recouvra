<?php

namespace App\Reminder\Application;

/**
 * Tout montant et toute date écrits dans le brouillon doivent faire partie des faits fournis.
 * Exemple : faits « 2 400,00 € », texte « 2 500,00 € » → valeur inventée.
 */
final class DraftGuard
{
    // « 2 400,00 € », « 2400 € », « 40 € »
    private const MONEY = '/(\d{1,3}(?:[ \x{00A0}\x{202F}.]\d{3})+|\d+)(?:,(\d{1,2}))?\s*€/u';
    private const DATE = '/\b(\d{1,2})\/(\d{1,2})\/(\d{4})\b/';

    /**
     * @param array<string, string> $facts
     *
     * @return list<string> valeurs du texte absentes des faits (vide = texte accepté)
     */
    public static function inventedValues(string $text, array $facts): array
    {
        $allowedText = implode(' ', $facts);
        $allowedAmounts = self::amounts($allowedText);
        $allowedDates = self::dates($allowedText);

        $invented = [];
        foreach (self::amounts($text) as $written => $cents) {
            if (!\in_array($cents, $allowedAmounts, true)) {
                $invented[] = $written;
            }
        }
        foreach (self::dates($text) as $written => $date) {
            if (!\in_array($date, $allowedDates, true)) {
                $invented[] = $written;
            }
        }

        return $invented;
    }

    /**
     * @return array<string, int> texte trouvé => centimes
     */
    private static function amounts(string $text): array
    {
        preg_match_all(self::MONEY, $text, $matches, \PREG_SET_ORDER);

        $amounts = [];
        foreach ($matches as $match) {
            $euros = (int) preg_replace('/\D/', '', $match[1]);
            $cents = (int) str_pad($match[2] ?? '', 2, '0');
            $amounts[$match[0]] = $euros * 100 + $cents;
        }

        return $amounts;
    }

    /**
     * @return array<string, string> texte trouvé => AAAA-MM-JJ
     */
    private static function dates(string $text): array
    {
        preg_match_all(self::DATE, $text, $matches, \PREG_SET_ORDER);

        $dates = [];
        foreach ($matches as $match) {
            $dates[$match[0]] = \sprintf('%s-%02d-%02d', $match[3], (int) $match[2], (int) $match[1]);
        }

        return $dates;
    }
}
