<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Product;

/**
 * The words of a text, lower-cased and without accents. Shared by the features that compare text;
 * each feature applies its own rule on top (Brand joins them, TitleTokens keeps them once).
 */
final class NormalisedWords
{
    /**
     * @return list<string>
     */
    public static function of(string $text): array
    {
        // Split each accented letter into the letter and its accent ("é" becomes "e" + "´").
        $decomposed = \Normalizer::normalize(mb_strtolower($text), \Normalizer::FORM_D);
        if (!is_string($decomposed)) {
            return [];
        }

        // Remove the accents left alone by the split (Unicode non-spacing marks).
        $withoutAccents = preg_replace('/\p{Mn}+/u', '', $decomposed) ?? '';

        // Split into words wherever there are characters that are neither letters nor digits (spaces, "'", "-", "/", "&"…).
        return preg_split('/[^\p{L}\p{N}]+/u', $withoutAccents, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }
}
