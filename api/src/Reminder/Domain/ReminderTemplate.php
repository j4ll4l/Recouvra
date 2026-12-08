<?php

namespace App\Reminder\Domain;

/**
 * Remplace les variables {nom} d'un modèle de relance.
 */
final class ReminderTemplate
{
    /** Variables autorisées dans l'objet et le texte d'une étape */
    public const VARIABLES = [
        'client', 'numero', 'montant_du', 'echeance', 'jours_retard',
        'penalites', 'indemnite', 'total_exigible', 'entreprise',
    ];

    /**
     * @param array<string, string> $values ex. ['numero' => 'F-2026-0003']
     */
    public static function render(string $template, array $values): string
    {
        $replacements = [];
        foreach ($values as $name => $value) {
            $replacements['{'.$name.'}'] = $value;
        }

        // strtr remplace tout en un seul passage : une valeur qui contient
        // elle-même « {numero} » (un nom de client farfelu) n'est pas remplacée à son tour
        return strtr($template, $replacements);
    }

    /**
     * Variables du modèle qui n'existent pas (ex. une faute de frappe : {montant}).
     *
     * @return list<string>
     */
    public static function unknownVariables(string $template): array
    {
        preg_match_all('/\{(\w+)\}/u', $template, $matches);

        return array_values(array_unique(array_diff($matches[1], self::VARIABLES)));
    }
}
