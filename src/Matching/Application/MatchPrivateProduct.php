<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Application;

use ProductMatching\Matching\Domain\Candidate\CandidateGenerator;
use ProductMatching\Matching\Domain\Candidate\Candidates;
use ProductMatching\Matching\Domain\Candidate\RivalStores;
use ProductMatching\Matching\Domain\Decision\AmbiguityGuard;
use ProductMatching\Matching\Domain\Decision\Clock;
use ProductMatching\Matching\Domain\Decision\ConfidencePolicy;
use ProductMatching\Matching\Domain\Decision\DecidedCandidate;
use ProductMatching\Matching\Domain\Decision\MatchingOutcome;
use ProductMatching\Matching\Domain\Decision\MatchingRun;
use ProductMatching\Matching\Domain\Decision\PolicyVersion;
use ProductMatching\Matching\Domain\Decision\ReviewSnapshots;
use ProductMatching\Matching\Domain\Decision\Scorer;
use ProductMatching\Matching\Domain\Decision\SuggestionLimit;
use ProductMatching\Matching\Domain\Evidence\Comparator;
use ProductMatching\Matching\Domain\Evidence\PairEvidence;
use ProductMatching\Matching\Domain\Product\PrivateProduct;

/**
 * Use case: match one private product against the active public products of the rival stores its own store follows.
 * Candidates, then evidence and a score per pair, then the confidence policy, the ambiguity guard and the suggestion limit.
 * Every match of one run is stamped with the same time from the clock, and the policy version.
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
        private SuggestionLimit $suggestionLimit,
        private Clock $clock,
        private PolicyVersion $policyVersion,
        private ReviewSnapshots $reviewSnapshots,
        private RivalStores $rivalStores,
    ) {
    }

    public function match(PrivateProduct $product): MatchingOutcome
    {
        $rivalStoreIds = $this->rivalStores->of($product->identity->storeId);
        $found = [];
        foreach ($this->passes as $pass) {
            array_push($found, ...$pass->candidatesFor($product, $rivalStoreIds));
        }

        $decided = [];
        foreach ((new Candidates(...$found))->toList() as $candidate) {
            $evidence = PairEvidence::collect($product, $candidate->publicProduct, ...$this->comparators);
            $score = $this->scorer->score($evidence);
            $decided[] = new DecidedCandidate($candidate->publicProduct, $candidate->source, $evidence, $this->policy->decide($evidence, $score), $score);
        }

        return MatchingOutcome::of(
            new MatchingRun($product->identity, $this->clock->now(), $this->policyVersion, $this->reviewSnapshots),
            $this->suggestionLimit,
            $this->guard->equivalentOffers,
            $rivalStoreIds,
            ...$this->guard->apply(...$decided),
        );
    }
}
