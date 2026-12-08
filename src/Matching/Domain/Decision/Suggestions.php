<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Decision;

/**
 * The suggestions of one private product, ranked by score, highest first, and cut to the suggestion limit
 * across all rival stores.
 */
final readonly class Suggestions
{
    /** @var list<DecidedCandidate> */
    private array $ranked;

    public function __construct(SuggestionLimit $limit, DecidedCandidate ...$suggestions)
    {
        $ranked = array_values($suggestions);
        usort($ranked, static fn (DecidedCandidate $a, DecidedCandidate $b): int => $b->score->value <=> $a->score->value);
        $this->ranked = array_slice($ranked, 0, $limit->value);
    }

    /**
     * @return list<DecidedCandidate>
     */
    public function toList(): array
    {
        return $this->ranked;
    }
}
