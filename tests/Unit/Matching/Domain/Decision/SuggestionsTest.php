<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Unit\Matching\Domain\Decision;

use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Domain\Decision\DecidedCandidate;
use ProductMatching\Matching\Domain\Decision\MatchingMethod;
use ProductMatching\Matching\Domain\Decision\PairDecision;
use ProductMatching\Matching\Domain\Decision\Score;
use ProductMatching\Matching\Domain\Decision\SuggestionLimit;
use ProductMatching\Matching\Domain\Decision\Suggestions;
use ProductMatching\Tests\Builder\DecidedCandidateBuilder;
use ProductMatching\Tests\Builder\ProductBuilder;

final class SuggestionsTest extends TestCase
{
    public function testSuggestionsAreRankedByScoreAndLimitedAcrossRivalStores(): void
    {
        // Real store IDs from the sample, made-up product codes and limit.
        $low = self::suggestion('28349', 'moab-46', 0.6);
        $high = self::suggestion('28843', 'moab-47', 0.9);
        $middle = self::suggestion('28349', 'moab-45', 0.7);

        $suggestions = new Suggestions(new SuggestionLimit(2), $low, $high, $middle);

        self::assertEquals([$high, $middle], $suggestions->toList());
    }

    private static function suggestion(string $storeId, string $code, float $score): DecidedCandidate
    {
        return DecidedCandidateBuilder::decided(
            ProductBuilder::aProduct()->withIdentity($storeId, $code)->buildPublic(),
            PairDecision::suggestion('score reaches the minimum', MatchingMethod::AutomatedDecision),
            new Score($score),
        );
    }
}
