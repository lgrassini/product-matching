<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Product;

/**
 * Token Jaccard (D-016): the distinct words both lists share over the distinct words in either, from 0 to 1.
 * Shared by the features compared as words (title tokens, category tags). No words on either side share nothing, so they are 0.
 */
final class TokenJaccard
{
    /**
     * @param list<string> $tokens
     * @param list<string> $otherTokens
     */
    public static function between(array $tokens, array $otherTokens): float
    {
        $allWords = count(array_unique([...$tokens, ...$otherTokens]));
        if ($allWords === 0) {
            return 0.0;
        }

        return count(array_intersect(array_unique($tokens), $otherTokens)) / $allWords;
    }
}
