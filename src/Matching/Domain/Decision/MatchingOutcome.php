<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Decision;

/**
 * The result of one matching run for one private product: its new connections and its ranked suggestions,
 * each with a reason. Non-matches are dropped. Built once, never changed.
 */
final readonly class MatchingOutcome
{
    private function __construct(
        private Connections $connections,
        private Suggestions $suggestions,
    ) {
    }

    public static function of(int $suggestionLimit, DecidedCandidate ...$decided): self
    {
        $connections = [];
        $suggestions = [];
        foreach ($decided as $candidate) {
            if ($candidate->decision->isConnection()) {
                $connections[] = $candidate;
            } elseif ($candidate->decision->isSuggestion()) {
                $suggestions[] = $candidate;
            }
        }

        return new self(new Connections(...$connections), new Suggestions($suggestionLimit, ...$suggestions));
    }

    /**
     * @return list<DecidedCandidate>
     */
    public function connections(): array
    {
        return $this->connections->toList();
    }

    /**
     * @return list<DecidedCandidate>
     */
    public function suggestions(): array
    {
        return $this->suggestions->toList();
    }
}
