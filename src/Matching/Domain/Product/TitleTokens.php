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
        $this->tokens = array_values(array_unique(NormalisedWords::of($title)));
    }

    /**
     * Token Jaccard (D-016): the words both titles share over the words in either, from 0 to 1.
     * Two titles with no words share nothing, so they are 0.
     */
    public function similarityTo(self $other): float
    {
        $allWords = count(array_unique([...$this->tokens, ...$other->tokens]));
        if ($allWords === 0) {
            return 0.0;
        }

        return count(array_intersect($this->tokens, $other->tokens)) / $allWords;
    }
}
