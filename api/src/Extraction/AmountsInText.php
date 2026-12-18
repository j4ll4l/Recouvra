<?php

declare(strict_types=1);

namespace App\Extraction;

/**
 * Lists every amount written in the invoice text ("3 707,00", "3707.00", "1.150,00"), in cents.
 * An amount returned by the AI that is not in this list was invented: it is discarded.
 */
final class AmountsInText
{
    // Groups of 3 digits separated by space, no-break space, narrow no-break space or dot, then 2 decimals
    private const string PATTERN = '/\d{1,3}(?:[ \x{00A0}\x{202F}.]\d{3})*[.,]\d{2}(?!\d)|\d+[.,]\d{2}(?!\d)/u';

    /**
     * @return list<int>
     */
    public static function find(string $text): array
    {
        preg_match_all(self::PATTERN, $text, $matches);

        $cents = [];
        foreach ($matches[0] as $match) {
            // "1 380,00" may be "quantity 1" + "380,00": keep every suffix ("1 380,00" and "380,00")
            $parts = preg_split('/[ \x{00A0}\x{202F}.](?=\d{3})/u', substr($match, 0, -3)) ?: [];
            $decimals = substr($match, -2);

            for ($i = 0, $n = \count($parts); $i < $n; ++$i) {
                // "3 000,00" must not also give "000,00" = 0 €: a real amount never starts with 0
                if ($i > 0 && str_starts_with($parts[$i], '0')) {
                    continue;
                }
                $cents[] = (int) (implode('', \array_slice($parts, $i)).$decimals);
            }
        }

        return array_values(array_unique($cents));
    }
}
