<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Product;

/**
 * A brand in normalised form, so its spellings compare equal ("On-Running" and "ON RUNNING").
 */
final readonly class Brand
{
    public string $value;

    public function __construct(string $spelling)
    {
        $this->value = self::normalise($spelling);
    }

    private static function normalise(string $spelling): string
    {
        // Split each accented letter into the letter and its accent ("é" becomes "e" + "´").
        $decomposed = \Normalizer::normalize(mb_strtolower($spelling), \Normalizer::FORM_D);
        if (!is_string($decomposed)) {
            return '';
        }

        // Remove the accents left alone by the split (Unicode non-spacing marks).
        $withoutAccents = preg_replace('/\p{Mn}+/u', '', $decomposed) ?? '';

        // Turn every run of characters that are neither letters nor digits into one space.
        $words = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $withoutAccents) ?? '';

        return trim($words);
    }
}
