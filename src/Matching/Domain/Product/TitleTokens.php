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
     * Token Jaccard (D-016), from 0 to 1.
     */
    public function similarityTo(self $other): float
    {
        return TokenJaccard::between($this->tokens, $other->tokens);
    }
}
