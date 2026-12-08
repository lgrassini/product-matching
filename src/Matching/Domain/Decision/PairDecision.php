<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Decision;

/**
 * What the confidence policy decides for one pair, with the reason given by the rule that decided.
 * Every kind is a valid result, never an error.
 */
final readonly class PairDecision
{
    private function __construct(
        public PairDecisionKind $kind,
        public string $reason,
    ) {
    }

    public static function connection(string $reason): self
    {
        return new self(PairDecisionKind::Connection, $reason);
    }

    public static function suggestion(string $reason): self
    {
        return new self(PairDecisionKind::Suggestion, $reason);
    }

    public static function nonMatch(string $reason): self
    {
        return new self(PairDecisionKind::NonMatch, $reason);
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
