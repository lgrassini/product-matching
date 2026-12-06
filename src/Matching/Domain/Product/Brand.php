<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Product;

/**
 * A brand in normalised form, so its spellings compare equal: only letters and digits are kept,
 * and "&" or the word "and" is dropped ("Levi's" and "levis", "Only & Sons" and "Only and Sons").
 */
final readonly class Brand
{
    private const string AND = 'and';

    public string $value;

    public function __construct(string $spelling)
    {
        $value = self::normalise($spelling);
        if ($value === '') {
            throw InvalidBrand::noLettersOrDigits($spelling);
        }

        $this->value = $value;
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

        // Split into words wherever there are characters that are neither letters nor digits (spaces, "'", "-", "&", "."…).
        $words = preg_split('/[^\p{L}\p{N}]+/u', $withoutAccents, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return implode('', array_filter($words, static fn (string $word): bool => $word !== self::AND));
    }
}
