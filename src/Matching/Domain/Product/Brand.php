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

    /** @var list<string> */
    private array $words;

    public function __construct(string $spelling)
    {
        $words = array_values(array_filter(
            NormalisedWords::of($spelling),
            static fn (string $word): bool => $word !== self::AND,
        ));
        $value = implode('', $words);
        if ($value === '') {
            throw InvalidBrand::noLettersOrDigits($spelling);
        }

        $this->words = $words;
        $this->value = $value;
    }

    /**
     * True when the other brand is this brand's first words, joined, followed by more words:
     * "adidas Performance" is a sub-brand of "adidas", and "Rip Curl Australia" of "RIPCURL".
     * Whole words only, so "Only" is not a sub-brand of "On".
     */
    public function isSubBrandOf(self $other): bool
    {
        $leadingWords = '';
        foreach (array_slice($this->words, 0, -1) as $word) {
            $leadingWords .= $word;
            if ($leadingWords === $other->value) {
                return true;
            }
        }

        return false;
    }
}
