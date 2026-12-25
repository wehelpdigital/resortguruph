<?php

namespace App\Support;

/**
 * How many words of a page's address its title repeats. SEO audits (Ubersuggest's "SEO friendly URL: keywords
 * check") call an address keyword-poor when its title shares fewer than two of its words: a title should name
 * what the address names ("Abalin: June Beetle Grubs Cooked in Cagayan Valley" at
 * /filipino-food-dishes-what-to-eat/abalin shares only "abalin").
 *
 * Words are compared whole and lower case, accents dropped ("Piña" = "pina"); an apostrophe joins its word
 * ("Rizal's" is "rizals", not "rizal"), hyphens split ("halo-halo" counts once), and plural and singular differ
 * ("marker" is not "markers"), as the audit reads them.
 */
final class UrlWords
{
    public const MIN = 2;

    /** Distinct words of the path that the text has. */
    public static function shared(string $text, string $path): int
    {
        return count(array_intersect(self::words($path), self::words($text)));
    }

    /** True when the title repeats enough of the address. */
    public static function enough(string $text, string $path): bool
    {
        return self::shared($text, $path) >= self::MIN;
    }

    /** @return string[] distinct lower-case words */
    public static function words(string $s): array
    {
        $s = (string) preg_replace("~['\u{2019}]~u", '', $s);
        if (class_exists(\Normalizer::class)) $s = (string) preg_replace('~\p{Mn}+~u', '', (string) \Normalizer::normalize($s, \Normalizer::FORM_D));
        return array_values(array_unique(array_filter(preg_split('~[^a-z0-9]+~', mb_strtolower($s)), fn ($w) => $w !== '')));
    }
}
