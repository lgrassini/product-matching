<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Decision;

/**
 * What the confidence policy decides for one pair, with the reason and the matching method given by the rule that decided.
 * Every kind is a valid result, never an error.
 */
final readonly class PairDecision
{
    private function __construct(
        public PairDecisionKind $kind,
        public string $reason,
        public MatchingMethod $method,
    ) {
    }

    public static function connection(string $reason, MatchingMethod $method): self
    {
        return new self(PairDecisionKind::Connection, $reason, $method);
    }

    public static function suggestion(string $reason, MatchingMethod $method): self
    {
        return new self(PairDecisionKind::Suggestion, $reason, $method);
    }

    public static function nonMatch(string $reason, MatchingMethod $method): self
    {
        return new self(PairDecisionKind::NonMatch, $reason, $method);
    }

    public function isConnection(): bool
    {
        return $this->kind === PairDecisionKind::Connection;
    }

    public function isSuggestion(): bool
    {
        return $this->kind === PairDecisionKind::Suggestion;
    }
}
