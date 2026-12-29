<?php

declare(strict_types=1);

namespace App\Navigation;

/**
 * The texts of the top bar (Vistas/Templates/Components/topBar.php), shared by
 * the Vue screens (headerAdmin.php) and the legacy pages of the new interface
 * (legacyHeader.php).
 */
final class TopBar
{
    /** Words that stay lowercase inside a name, unless they open it. */
    private const array LOWERCASE_WORDS = ['de', 'del', 'la', 'las', 'los', 'el', 'y', 'e', 'en', 'para', 'por'];

    /** The longest name the bar prints whole when the entity has an acronym. */
    private const int LONGEST_NAME = 50;

    /** Words kept in capitals: acronyms common in entity names. */
    private const array UPPERCASE_WORDS = ['sas', 'esp', 'ese', 'ltda', 'nit', 'jac'];

    /**
     * The entity name as the bar shows it: "MUNICIPIO DE CUBARRAL" becomes
     * "Municipio de Cubarral". configbasica keeps it in capitals, which read
     * louder than the module title next to it.
     */
    public static function entityName(string $name): string
    {
        $words = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        foreach ($words as $index => $word) {
            $lower = mb_strtolower($word, 'UTF-8');
            $bare = str_replace(['.', ','], '', $lower);
            if (in_array($bare, self::UPPERCASE_WORDS, true)) {
                $words[$index] = mb_strtoupper($word, 'UTF-8');
            } elseif ($index > 0 && in_array($lower, self::LOWERCASE_WORDS, true)) {
                $words[$index] = $lower;
            } else {
                $words[$index] = mb_convert_case($lower, MB_CASE_TITLE, 'UTF-8');
            }
        }

        return implode(' ', $words);
    }

    /**
     * The name as the bar prints it: the entity's acronym when the name is too
     * long for it. Some entities keep something else in `sigla` (a check digit,
     * a cut name), so only a single word with letters counts as one.
     */
    public static function shortEntityName(string $name, string $acronym): string
    {
        $acronym = trim($acronym);
        $isAcronym = preg_match('/^(?=.*\p{L})\S+$/u', $acronym) === 1;

        return $isAcronym && mb_strlen(trim($name)) > self::LONGEST_NAME ? mb_strtoupper($acronym) : self::entityName($name);
    }

    /**
     * A user or profile name with each word capitalized, as the old header
     * printed it (ucwords(strtolower())), but safe for accented letters.
     */
    public static function personName(string $name): string
    {
        return mb_convert_case(trim($name), MB_CASE_TITLE, 'UTF-8');
    }
}
