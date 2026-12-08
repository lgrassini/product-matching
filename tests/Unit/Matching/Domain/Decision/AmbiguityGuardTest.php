<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Unit\Matching\Domain\Decision;

use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Domain\Decision\AmbiguityGuard;
use ProductMatching\Matching\Domain\Decision\EquivalenceThreshold;
use ProductMatching\Matching\Domain\Decision\EquivalentOffers;
use ProductMatching\Matching\Domain\Decision\MatchingMethod;
use ProductMatching\Matching\Domain\Decision\PairDecision;
use ProductMatching\Matching\Domain\Decision\Score;
use ProductMatching\Tests\Builder\DecidedCandidateBuilder;
use ProductMatching\Tests\Builder\ProductBuilder;

final class AmbiguityGuardTest extends TestCase
{
    public function testOneConnectionPerRivalStoreStaysAConnection(): void
    {
        // Real store IDs from the sample, made-up product codes.
        $candidates = [
            DecidedCandidateBuilder::decided(ProductBuilder::aProduct()->withIdentity('28349', 'moab-47')->buildPublic(), PairDecision::connection('trusted GTIN agrees', MatchingMethod::DeterministicRule), new Score(0.9)),
            DecidedCandidateBuilder::decided(ProductBuilder::aProduct()->withIdentity('28843', 'moab-47')->buildPublic(), PairDecision::connection('trusted GTIN agrees', MatchingMethod::DeterministicRule), new Score(0.8)),
            DecidedCandidateBuilder::decided(ProductBuilder::aProduct()->withIdentity('28349', 'moab-46')->buildPublic(), PairDecision::suggestion('score reaches the minimum', MatchingMethod::AutomatedDecision), new Score(0.6)),
        ];

        self::assertEquals($candidates, new AmbiguityGuard(new EquivalentOffers(new EquivalenceThreshold(0.8)))->apply(...$candidates));
    }

    public function testSeveralConnectionsInOneRivalStoreAreAllDemotedToSuggestions(): void
    {
        // Two different Buff neck warmers share one EAN in store 28349. The other store's code is made up.
        $dryFlx = ProductBuilder::aProduct()->withIdentity('28349', '100044')->buildPublic();
        $polar = ProductBuilder::aProduct()->withIdentity('28349', '100072')->buildPublic();
        $otherStore = ProductBuilder::aProduct()->withIdentity('28843', 'buff-polar')->buildPublic();

        $decided = new AmbiguityGuard(new EquivalentOffers(new EquivalenceThreshold(0.8)))->apply(
            DecidedCandidateBuilder::decided($dryFlx, PairDecision::connection('trusted GTIN agrees', MatchingMethod::DeterministicRule), new Score(0.7)),
            DecidedCandidateBuilder::decided($polar, PairDecision::connection('trusted GTIN agrees', MatchingMethod::DeterministicRule), new Score(0.9)),
            DecidedCandidateBuilder::decided($otherStore, PairDecision::connection('trusted GTIN agrees', MatchingMethod::DeterministicRule), new Score(0.8)),
        );

        self::assertEquals([
            DecidedCandidateBuilder::decided($dryFlx, PairDecision::suggestion('several connections in one rival store', MatchingMethod::DeterministicRule), new Score(0.7)),
            DecidedCandidateBuilder::decided($polar, PairDecision::suggestion('several connections in one rival store', MatchingMethod::DeterministicRule), new Score(0.9)),
            DecidedCandidateBuilder::decided($otherStore, PairDecision::connection('trusted GTIN agrees', MatchingMethod::DeterministicRule), new Score(0.8)),
        ], $decided);
    }

    public function testSeveralConnectionsInOneRivalStoreStayConnectionsWhenTheyAreEquivalentOffers(): void
    {
        // The two real listings of one TYR latex swim cap in store 28843, both qualifying as connections:
        // the customer gets both prices. Threshold 0.8.
        $cap = ProductBuilder::aProduct()->withGtin('00036702211000')->withBrand('Tyr');
        $candidates = [
            DecidedCandidateBuilder::decided($cap->withIdentity('28843', '2895345')->withTitle('Bonnet de bain latex Tyr Blanc Tyr')->buildPublic(), PairDecision::connection('trusted GTIN agrees', MatchingMethod::DeterministicRule), new Score(0.9)),
            DecidedCandidateBuilder::decided($cap->withIdentity('28843', '2287988')->withTitle('Bonnet de Bain Tyr Solid Latex Blanc Tyr')->buildPublic(), PairDecision::connection('trusted GTIN agrees', MatchingMethod::DeterministicRule), new Score(0.85)),
        ];

        self::assertEquals($candidates, new AmbiguityGuard(new EquivalentOffers(new EquivalenceThreshold(0.8)))->apply(...$candidates));
    }

    public function testConnectionsThatAreNotAllEquivalentOffersOfEachOtherAreAllDemoted(): void
    {
        // The two real TYR cap listings of store 28843, and a made-up junior cap sharing their EAN. The junior cap is
        // close enough to the first listing (6 of 7 words, 0.86) but not to the second (6 of 8, 0.75), so the three
        // are not equivalent offers of each other: every pair counts, not only pairs with the first.
        $cap = ProductBuilder::aProduct()->withGtin('00036702211000')->withBrand('Tyr');
        $latexCap = $cap->withIdentity('28843', '2895345')->withTitle('Bonnet de bain latex Tyr Blanc Tyr')->buildPublic();
        $solidCap = $cap->withIdentity('28843', '2287988')->withTitle('Bonnet de Bain Tyr Solid Latex Blanc Tyr')->buildPublic();
        $juniorCap = $cap->withIdentity('28843', 'junior-cap')->withTitle('Bonnet de bain latex Tyr Blanc Junior Tyr')->buildPublic();

        $decided = new AmbiguityGuard(new EquivalentOffers(new EquivalenceThreshold(0.8)))->apply(
            DecidedCandidateBuilder::decided($latexCap, PairDecision::connection('trusted GTIN agrees', MatchingMethod::DeterministicRule), new Score(0.9)),
            DecidedCandidateBuilder::decided($solidCap, PairDecision::connection('trusted GTIN agrees', MatchingMethod::DeterministicRule), new Score(0.85)),
            DecidedCandidateBuilder::decided($juniorCap, PairDecision::connection('trusted GTIN agrees', MatchingMethod::DeterministicRule), new Score(0.8)),
        );

        self::assertEquals([
            DecidedCandidateBuilder::decided($latexCap, PairDecision::suggestion('several connections in one rival store', MatchingMethod::DeterministicRule), new Score(0.9)),
            DecidedCandidateBuilder::decided($solidCap, PairDecision::suggestion('several connections in one rival store', MatchingMethod::DeterministicRule), new Score(0.85)),
            DecidedCandidateBuilder::decided($juniorCap, PairDecision::suggestion('several connections in one rival store', MatchingMethod::DeterministicRule), new Score(0.8)),
        ], $decided);
    }
}
