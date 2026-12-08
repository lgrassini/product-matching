<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Unit\Matching\Domain\Decision;

use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Domain\Decision\AmbiguousConnections;
use ProductMatching\Matching\Domain\Decision\Connections;
use ProductMatching\Matching\Domain\Decision\DecidedCandidate;
use ProductMatching\Matching\Domain\Decision\EquivalenceThreshold;
use ProductMatching\Matching\Domain\Decision\EquivalentOffers;
use ProductMatching\Matching\Domain\Decision\MatchingMethod;
use ProductMatching\Matching\Domain\Decision\PairDecision;
use ProductMatching\Matching\Domain\Decision\Score;
use ProductMatching\Tests\Builder\DecidedCandidateBuilder;
use ProductMatching\Tests\Builder\ProductBuilder;

final class ConnectionsTest extends TestCase
{
    public function testASecondConnectionInOneRivalStoreIsRejected(): void
    {
        // The two Buff neck warmers sharing one EAN in store 28349, as if the ambiguity guard had been skipped.
        $this->expectException(AmbiguousConnections::class);
        $this->expectExceptionMessage('Rival store 28349 has connections that are not equivalent offers of each other.');

        new Connections(
            new EquivalentOffers(new EquivalenceThreshold(0.8)),
            self::connection('100044'),
            self::connection('100072'),
        );
    }

    public function testASecondConnectionInOneRivalStoreIsAcceptedWhenItIsAnEquivalentOffer(): void
    {
        // The two real TYR cap listings of store 28843: equivalent offers, so both may be connected. Threshold 0.8.
        $cap = ProductBuilder::aProduct()->withGtin('00036702211000')->withBrand('Tyr');
        $latexCap = DecidedCandidateBuilder::decided($cap->withIdentity('28843', '2895345')->withTitle('Bonnet de bain latex Tyr Blanc Tyr')->buildPublic(), PairDecision::connection('trusted GTIN agrees', MatchingMethod::DeterministicRule), new Score(0.9));
        $solidCap = DecidedCandidateBuilder::decided($cap->withIdentity('28843', '2287988')->withTitle('Bonnet de Bain Tyr Solid Latex Blanc Tyr')->buildPublic(), PairDecision::connection('trusted GTIN agrees', MatchingMethod::DeterministicRule), new Score(0.85));

        $connections = new Connections(new EquivalentOffers(new EquivalenceThreshold(0.8)), $latexCap, $solidCap);

        self::assertEquals([$latexCap, $solidCap], $connections->toList());
    }

    private static function connection(string $code): DecidedCandidate
    {
        return DecidedCandidateBuilder::decided(
            ProductBuilder::aProduct()->withIdentity('28349', $code)->buildPublic(),
            PairDecision::connection('trusted GTIN agrees', MatchingMethod::DeterministicRule),
            new Score(0.9),
        );
    }
}
