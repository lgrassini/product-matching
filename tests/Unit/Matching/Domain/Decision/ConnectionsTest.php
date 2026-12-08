<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Unit\Matching\Domain\Decision;

use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Domain\Decision\AmbiguousConnections;
use ProductMatching\Matching\Domain\Decision\Connections;
use ProductMatching\Matching\Domain\Decision\DecidedCandidate;
use ProductMatching\Matching\Domain\Decision\PairDecision;
use ProductMatching\Matching\Domain\Decision\Score;
use ProductMatching\Tests\Builder\ProductBuilder;

final class ConnectionsTest extends TestCase
{
    public function testASecondConnectionInOneRivalStoreIsRejected(): void
    {
        // The two Buff neck warmers sharing one EAN in store 28349, as if the ambiguity guard had been skipped.
        $this->expectException(AmbiguousConnections::class);

        new Connections(
            self::connection('100044'),
            self::connection('100072'),
        );
    }

    private static function connection(string $code): DecidedCandidate
    {
        return new DecidedCandidate(
            ProductBuilder::aProduct()->withIdentity('28349', $code)->buildPublic(),
            PairDecision::connection('trusted GTIN agrees'),
            new Score(0.9),
        );
    }
}
