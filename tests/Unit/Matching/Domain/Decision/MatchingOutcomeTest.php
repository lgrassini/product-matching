<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Unit\Matching\Domain\Decision;

use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Domain\Decision\DecidedCandidate;
use ProductMatching\Matching\Domain\Decision\EquivalenceThreshold;
use ProductMatching\Matching\Domain\Decision\EquivalentOffers;
use ProductMatching\Matching\Domain\Decision\MatchingOutcome;
use ProductMatching\Matching\Domain\Decision\MatchingMethod;
use ProductMatching\Matching\Domain\Decision\PairDecision;
use ProductMatching\Matching\Domain\Decision\Score;
use ProductMatching\Matching\Domain\Decision\SuggestionLimit;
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

        $outcome = MatchingOutcome::of(new SuggestionLimit(1), new EquivalentOffers(new EquivalenceThreshold(0.8)), ['28843', '28349'], $connection, $weakSuggestion, $strongSuggestion, $nonMatch);

        self::assertEquals([$connection], $outcome->connections());
        self::assertEquals([$strongSuggestion], $outcome->suggestions());
    }

    private static function decided(string $storeId, string $code, PairDecision $decision, float $score): DecidedCandidate
    {
        return new DecidedCandidate(ProductBuilder::aProduct()->withIdentity($storeId, $code)->buildPublic(), $decision, new Score($score));
    }
}
