<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Unit\Matching\Domain\Decision;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Domain\Decision\InvalidWeights;
use ProductMatching\Matching\Domain\Decision\WeightedScorer;
use ProductMatching\Matching\Domain\Evidence\BrandEvidence;
use ProductMatching\Matching\Domain\Evidence\CategoryEvidence;
use ProductMatching\Matching\Domain\Evidence\Evidence;
use ProductMatching\Matching\Domain\Evidence\GtinEvidence;
use ProductMatching\Matching\Domain\Evidence\PairEvidence;
use ProductMatching\Matching\Domain\Evidence\TitleEvidence;
use ProductMatching\Matching\Domain\Product\TrustLevel;
use ProductMatching\Tests\Builder\GtinAgreement;

final class WeightedScorerTest extends TestCase
{
    #[DataProvider('pairs')]
    public function testTheScoreIsTheWeightedAverageOfTheKnownEvidence(PairEvidence $pairEvidence, float $score): void
    {
        // Made-up weights, injected as configuration.
        $scorer = new WeightedScorer([
            GtinEvidence::class => 4.0,
            BrandEvidence::class => 2.0,
            TitleEvidence::class => 3.0,
            CategoryEvidence::class => 1.0,
        ]);

        self::assertEqualsWithDelta($score, $scorer->score($pairEvidence)->value, 0.0001);
    }

    /**
     * @return iterable<string, array{PairEvidence, float}>
     */
    public static function pairs(): iterable
    {
        // (4 × 1 + 2 × 1 + 3 × 0.5 + 1 × 0) / (4 + 2 + 3 + 1) = 7.5 / 10
        yield 'every kind known' => [
            new PairEvidence(
                GtinAgreement::at(TrustLevel::Explicit),
                BrandEvidence::agree(),
                new TitleEvidence(0.5),
                new CategoryEvidence(0.0),
            ),
            0.75,
        ];
        // The unknown GTIN is left out: (2 × 1 + 3 × 0.5 + 1 × 0) / (2 + 3 + 1) = 3.5 / 6
        yield 'an unknown GTIN neither helps nor hurts' => [
            new PairEvidence(
                GtinEvidence::unknown(),
                BrandEvidence::agree(),
                new TitleEvidence(0.5),
                new CategoryEvidence(0.0),
            ),
            0.5833,
        ];
    }

    public function testWithNoKnownWeightedEvidenceTheScoreIsZero(): void
    {
        // Made-up weights on the GTIN and the brand only; both are unknown, as for a public product with neither.
        $scorer = new WeightedScorer([GtinEvidence::class => 4.0, BrandEvidence::class => 2.0]);

        $score = $scorer->score(new PairEvidence(
            GtinEvidence::unknown(),
            BrandEvidence::unknown(),
            new TitleEvidence(0.8),
            new CategoryEvidence(0.5),
        ));

        self::assertSame(0.0, $score->value);
    }

    /**
     * @param array<class-string<Evidence>, float> $weights
     */
    #[DataProvider('invalidWeights')]
    public function testWeightsMustBeGivenAndPositive(array $weights): void
    {
        $this->expectException(InvalidWeights::class);

        new WeightedScorer($weights);
    }

    /**
     * Made-up weights.
     *
     * @return iterable<string, array{array<class-string<Evidence>, float>}>
     */
    public static function invalidWeights(): iterable
    {
        yield 'no weights' => [[]];
        yield 'a zero weight' => [[TitleEvidence::class => 3.0, BrandEvidence::class => 0.0]];
        yield 'a negative weight' => [[TitleEvidence::class => 3.0, BrandEvidence::class => -1.0]];
    }
}
