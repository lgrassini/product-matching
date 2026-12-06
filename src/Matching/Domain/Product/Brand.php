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
        $words = array_filter(NormalisedWords::of($spelling), static fn (string $word): bool => $word !== self::AND);
        $value = implode('', $words);
        if ($value === '') {
            throw InvalidBrand::noLettersOrDigits($spelling);
        }

        $this->value = $value;
    }
}
