<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Application;

use ProductMatching\Matching\Domain\Candidate\CandidateGenerator;
use ProductMatching\Matching\Domain\Candidate\Candidates;
use ProductMatching\Matching\Domain\Decision\AmbiguityGuard;
use ProductMatching\Matching\Domain\Decision\ConfidencePolicy;
use ProductMatching\Matching\Domain\Decision\DecidedCandidate;
use ProductMatching\Matching\Domain\Decision\EquivalentOffers;
use ProductMatching\Matching\Domain\Decision\MatchingOutcome;
use ProductMatching\Matching\Domain\Decision\Scorer;
use ProductMatching\Matching\Domain\Decision\SuggestionLimit;
use ProductMatching\Matching\Domain\Evidence\Comparator;
use ProductMatching\Matching\Domain\Evidence\PairEvidence;
use ProductMatching\Matching\Domain\Product\PrivateProduct;

/**
 * Use case: match one private product against the active public products of the rival stores.
 * Candidates, then evidence and a score per pair, then the confidence policy, the ambiguity guard and the suggestion limit.
 */
final readonly class MatchPrivateProduct
{
    /**
     * @param list<CandidateGenerator> $passes
     * @param list<Comparator> $comparators
     */
    public function __construct(
        private array $passes,
        private array $comparators,
        private Scorer $scorer,
        private ConfidencePolicy $policy,
        private AmbiguityGuard $guard,
        private EquivalentOffers $equivalentOffers,
        private SuggestionLimit $suggestionLimit,
    ) {
    }

    /**
     * @param list<string> $rivalStoreIds
     */
    public function match(PrivateProduct $product, array $rivalStoreIds): MatchingOutcome
    {
        $found = [];
        foreach ($this->passes as $pass) {
            array_push($found, ...$pass->candidatesFor($product, $rivalStoreIds));
        }

        $decided = [];
        foreach ((new Candidates(...$found))->toList() as $candidate) {
            $evidence = PairEvidence::collect($product, $candidate, ...$this->comparators);
            $score = $this->scorer->score($evidence);
            $decided[] = new DecidedCandidate($candidate, $this->policy->decide($evidence, $score), $score);
        }

        return MatchingOutcome::of(
            $this->suggestionLimit,
            $this->equivalentOffers,
            $rivalStoreIds,
            ...$this->guard->apply(...$decided),
        );
    }
}
