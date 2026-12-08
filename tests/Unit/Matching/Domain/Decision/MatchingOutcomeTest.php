<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Unit\Matching\Domain\Decision;

use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Domain\Decision\DecidedCandidate;
use ProductMatching\Matching\Domain\Decision\EquivalenceThreshold;
use ProductMatching\Matching\Domain\Decision\EquivalentOffers;
use ProductMatching\Matching\Domain\Decision\MatchIdentity;
use ProductMatching\Matching\Domain\Decision\MatchingOutcome;
use ProductMatching\Matching\Domain\Decision\MatchingRun;
use ProductMatching\Matching\Domain\Decision\MatchingMethod;
use ProductMatching\Matching\Domain\Decision\PairDecision;
use ProductMatching\Matching\Domain\Decision\PolicyVersion;
use ProductMatching\Matching\Domain\Decision\ProductMatch;
use ProductMatching\Matching\Domain\Decision\ReviewSnapshot;
use ProductMatching\Matching\Domain\Decision\Score;
use ProductMatching\Matching\Domain\Decision\SuggestionLimit;
use ProductMatching\Matching\Domain\Product\ProductIdentity;
use ProductMatching\Matching\Infrastructure\Review\InMemoryReviewSnapshots;
use ProductMatching\Tests\Builder\DecidedCandidateBuilder;
use ProductMatching\Tests\Builder\ProductBuilder;

final class MatchingOutcomeTest extends TestCase
{
    public function testItKeepsTheConnectionsAndTheTopSuggestionsAndDropsTheNonMatches(): void
    {
        // Real store IDs from the sample, made-up product codes and suggestion limit.
        $connection = self::decided('28843', 'moab-47', PairDecision::connection('trusted GTIN agrees', MatchingMethod::DeterministicRule), 0.8);
        $weakSuggestion = self::decided('28349', 'moab-46', PairDecision::suggestion('score reaches the minimum', MatchingMethod::AutomatedDecision), 0.6);
        $strongSuggestion = self::decided('28349', 'moab-45', PairDecision::suggestion('score reaches the minimum', MatchingMethod::AutomatedDecision), 0.7);
        $nonMatch = self::decided('28349', 'moab-44', PairDecision::nonMatch('score below the minimum', MatchingMethod::AutomatedDecision), 0.2);

        $outcome = MatchingOutcome::of(self::matchingRun(new ProductIdentity('77210', 'moab-3-gtx', '47'), $connection, $weakSuggestion, $strongSuggestion, $nonMatch), new SuggestionLimit(1), new EquivalentOffers(new EquivalenceThreshold(0.8)), ['28843', '28349'], $connection, $weakSuggestion, $strongSuggestion, $nonMatch);

        self::assertEquals([new ProductIdentity('28843', 'moab-47', '')], self::publicIdentities($outcome->connections()));
        self::assertEquals([new ProductIdentity('28349', 'moab-45', '')], self::publicIdentities($outcome->suggestions()));
    }

    public function testEachConnectionAndSuggestionCarriesThePrivateAndThePublicIdentity(): void
    {
        // Real store IDs from the sample, made-up product codes.
        $private = new ProductIdentity('77210', 'moab-3-gtx', '47');
        $connection = self::decided('28843', 'moab-47', PairDecision::connection('trusted GTIN agrees', MatchingMethod::DeterministicRule), 0.8);
        $suggestion = self::decided('28349', 'moab-46', PairDecision::suggestion('score reaches the minimum', MatchingMethod::AutomatedDecision), 0.6);

        $outcome = MatchingOutcome::of(self::matchingRun($private, $connection, $suggestion), new SuggestionLimit(5), new EquivalentOffers(new EquivalenceThreshold(0.8)), ['28843', '28349'], $connection, $suggestion);

        self::assertEquals(new MatchIdentity($private, new ProductIdentity('28843', 'moab-47', '')), $outcome->connections()[0]->identity);
        self::assertEquals(new MatchIdentity($private, new ProductIdentity('28349', 'moab-46', '')), $outcome->suggestions()[0]->identity);
    }

    public function testItCountsEveryDecidedCandidateEvenTheOnesItDrops(): void
    {
        // Real store IDs from the sample, made-up product codes and suggestion limit. The count measures how many
        // candidates each private product costs, so the dropped non-match and the suggestion beyond the limit count too.
        $connection = self::decided('28843', 'moab-47', PairDecision::connection('trusted GTIN agrees', MatchingMethod::DeterministicRule), 0.8);
        $weakSuggestion = self::decided('28349', 'moab-46', PairDecision::suggestion('score reaches the minimum', MatchingMethod::AutomatedDecision), 0.6);
        $strongSuggestion = self::decided('28349', 'moab-45', PairDecision::suggestion('score reaches the minimum', MatchingMethod::AutomatedDecision), 0.7);
        $nonMatch = self::decided('28349', 'moab-44', PairDecision::nonMatch('score below the minimum', MatchingMethod::AutomatedDecision), 0.2);

        $outcome = MatchingOutcome::of(self::matchingRun(new ProductIdentity('77210', 'moab-3-gtx', '47'), $connection, $weakSuggestion, $strongSuggestion, $nonMatch), new SuggestionLimit(1), new EquivalentOffers(new EquivalenceThreshold(0.8)), ['28843', '28349'], $connection, $weakSuggestion, $strongSuggestion, $nonMatch);

        self::assertSame(4, $outcome->decidedCandidateCount());
    }

    /**
     * @param list<ProductMatch> $matches
     *
     * @return list<ProductIdentity>
     */
    private static function publicIdentities(array $matches): array
    {
        return array_map(static fn (ProductMatch $match): ProductIdentity => $match->identity->publicIdentity, $matches);
    }

    private static function decided(string $storeId, string $code, PairDecision $decision, float $score): DecidedCandidate
    {
        return DecidedCandidateBuilder::decided(ProductBuilder::aProduct()->withIdentity($storeId, $code)->buildPublic(), $decision, new Score($score));
    }

    /**
     * A run with a made-up time, policy version, and review snapshot for each public product.
     */
    private static function matchingRun(ProductIdentity $private, DecidedCandidate ...$decided): MatchingRun
    {
        $snapshots = new InMemoryReviewSnapshots();
        foreach ($decided as $candidate) {
            $snapshots->add($candidate->publicProduct->identity, new ReviewSnapshot($candidate->publicProduct->identity->code, '', '', '', ''));
        }

        return new MatchingRun($private, new \DateTimeImmutable('2026-12-08T10:00:00+00:00'), new PolicyVersion('2026-12-08.1'), $snapshots);
    }
}
