<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Unit\Matching\Domain\Decision;

use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Domain\Decision\AmbiguityGuard;
use ProductMatching\Matching\Domain\Decision\DecidedCandidate;
use ProductMatching\Matching\Domain\Decision\PairDecision;
use ProductMatching\Matching\Domain\Decision\Score;
use ProductMatching\Matching\Domain\Product\ProductIdentity;

final class AmbiguityGuardTest extends TestCase
{
    public function testOneConnectionPerRivalStoreStaysAConnection(): void
    {
        // Real store IDs from the sample, made-up product codes.
        $candidates = [
            new DecidedCandidate(new ProductIdentity('28349', 'moab-47', ''), PairDecision::connection('trusted GTIN agrees'), new Score(0.9)),
            new DecidedCandidate(new ProductIdentity('28843', 'moab-47', ''), PairDecision::connection('trusted GTIN agrees'), new Score(0.8)),
            new DecidedCandidate(new ProductIdentity('28349', 'moab-46', ''), PairDecision::suggestion('score reaches the minimum'), new Score(0.6)),
        ];

        self::assertEquals($candidates, (new AmbiguityGuard())->apply(...$candidates));
    }

    public function testSeveralConnectionsInOneRivalStoreAreAllDemotedToSuggestions(): void
    {
        // Two different Buff neck warmers share one EAN in store 28349. The other store's code is made up.
        $dryFlx = new ProductIdentity('28349', '100044', '');
        $polar = new ProductIdentity('28349', '100072', '');
        $otherStore = new ProductIdentity('28843', 'buff-polar', '');

        $decided = (new AmbiguityGuard())->apply(
            new DecidedCandidate($dryFlx, PairDecision::connection('trusted GTIN agrees'), new Score(0.7)),
            new DecidedCandidate($polar, PairDecision::connection('trusted GTIN agrees'), new Score(0.9)),
            new DecidedCandidate($otherStore, PairDecision::connection('trusted GTIN agrees'), new Score(0.8)),
        );

        self::assertEquals([
            new DecidedCandidate($dryFlx, PairDecision::suggestion('several connections in one rival store'), new Score(0.7)),
            new DecidedCandidate($polar, PairDecision::suggestion('several connections in one rival store'), new Score(0.9)),
            new DecidedCandidate($otherStore, PairDecision::connection('trusted GTIN agrees'), new Score(0.8)),
        ], $decided);
    }
}
