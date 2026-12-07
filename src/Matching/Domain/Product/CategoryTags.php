<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Product;

/**
 * The distinct normalised words of every category tag, in order of first appearance.
 * Words, not whole tags, because stores label the same category differently
 * ("pneus et roues" and "pneus, roues, chambres à air").
 */
final readonly class CategoryTags
{
    /** @var list<string> */
    public array $tokens;

    public function __construct(string $categoryTags)
    {
        $this->tokens = array_values(array_unique(NormalisedWords::of($categoryTags)));
    }

    /**
     * Token Jaccard (D-016), from 0 to 1.
     */
    public function overlapWith(self $other): float
    {
        return TokenJaccard::between($this->tokens, $other->tokens);
    }
}
