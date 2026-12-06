<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Product;

/**
 * The distinct normalised words of a title, in order of first appearance.
 */
final readonly class TitleTokens
{
    /** @var list<string> */
    public array $tokens;

    public function __construct(string $title)
    {
        // Split each accented letter into the letter and its accent ("é" becomes "e" + "´").
        $decomposed = \Normalizer::normalize(mb_strtolower($title), \Normalizer::FORM_D);
        if (!is_string($decomposed)) {
            $this->tokens = [];

            return;
        }

        // Remove the accents left alone by the split (Unicode non-spacing marks).
        $withoutAccents = preg_replace('/\p{Mn}+/u', '', $decomposed) ?? '';

        // Split into words wherever there are characters that are neither letters nor digits (spaces, "-", "/"…).
        $words = preg_split('/[^\p{L}\p{N}]+/u', $withoutAccents, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        $this->tokens = array_values(array_unique($words));
    }
}
