<?php

namespace App\Support;

use Illuminate\Support\Str;

/** Consistent capital letters for the text people type. Models apply it on saving through App\Casts\Capitalized. */
final class Capitalize
{
    /** Always in capitals in words(), however they are typed. The last ones are Roman numerals ("Region IV-A"). */
    private const ACRONYMS = 'NCR|BARMM|CALABARZON|MIMAROPA|SOCCSKSARGEN|OFW|BPO|LGU|ECCD|II|III|IV|VI|VII|VIII|IX|XI|XII|XIII';

    /** Small inside words(): "University of the Philippines". */
    private const SMALL_WORDS = 'of|the|and|in|at|for|to|ng|sa|mga';

    /** People's names: "juan DELA CRUZ iii" becomes "Juan Dela Cruz III". Mixed ones such as "McDonald" stay as typed. */
    public static function name(string $value): string
    {
        $words = explode(' ', Str::squish($value));
        foreach ($words as $position => $word) {
            // Typed with Caps Lock on: "JUAN" or "jUAN".
            if (preg_match('/^\pL\P{Ll}*\p{Lu}\P{Ll}*$/u', $word)) {
                $word = mb_strtolower($word);
            }

            $words[$position] = match (true) {
                $position > 0 && preg_match('/^(?:ii|iii|iv|vi|vii|viii)$/i', $word) === 1,
                // Initials used as a name: "AJ", "CJ", "JP", but not "Jo" or "Jr".
                preg_match('/^(?:[a-z]j|j[bcdfghklmnpqstvwxz])$/i', $word) === 1 => mb_strtoupper($word),
                default => self::firstLetters($word),
            };
        }

        return implode(' ', $words);
    }

    /** Addresses, schools, jobs and relationships: "brgy. SAN JOSE" typed in one case becomes "Brgy. San Jose". */
    public static function words(string $value): string
    {
        // Each part of an address on its own; a blank part keeps its place (see FormRules::joinAddress()).
        return implode(', ', array_map(function (string $part) {
            $part = Str::squish($part);
            // Typed with Caps Lock on. A short one is an acronym, such as "OFW".
            if (mb_strlen($part) > 3 && ! preg_match('/\p{Ll}/u', $part)) {
                $part = mb_strtolower($part);
            }

            $part = preg_replace_callback('/(?<=\s)(?:'.self::SMALL_WORDS.')(?=\s)/iu', fn ($word) => mb_strtolower($word[0]), self::firstLetters($part));

            return preg_replace_callback('/(?<![\pL\pN])(?:'.self::ACRONYMS.')(?![\pL\pN])/iu', fn ($word) => mb_strtoupper($word[0]), $part);
        }, explode(',', $value)));
    }

    /** Comments and notes: only the first letter. */
    public static function sentence(string $value): string
    {
        return Str::ucfirst(trim($value));
    }

    /** A capital at the start of every word, also after a hyphen and in "O'Neil", but not in "Mary's". */
    private static function firstLetters(string $value): string
    {
        return preg_replace_callback("/(?<![\pL\pM\pN'’])\pL|(?<=['’])\pL(?=\pL)/u", fn ($letter) => mb_strtoupper($letter[0]), $value);
    }
}
