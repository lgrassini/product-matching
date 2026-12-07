<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Unit\Matching\Domain\Decision;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Domain\Decision\ConfidencePolicy;
use ProductMatching\Matching\Domain\Decision\MinimumScoreRule;
use ProductMatching\Matching\Domain\Decision\PairDecision;
use ProductMatching\Matching\Domain\Decision\Score;
use ProductMatching\Matching\Domain\Evidence\BrandEvidence;
use ProductMatching\Matching\Domain\Evidence\GtinEvidence;
use ProductMatching\Matching\Domain\Evidence\PairEvidence;
use ProductMatching\Matching\Domain\Evidence\TitleEvidence;
use ProductMatching\Matching\Domain\Evidence\VariantEvidence;

final class ConfidencePolicyTest extends TestCase
{
    #[DataProvider('pairs')]
    public function testTheFirstRuleThatAppliesDecidesWithItsReason(
        PairEvidence $pairEvidence,
        float $score,
        PairDecision $decision,
    ): void {
        // Made-up configuration: minimum score 0.5.
        $minimumScore = new Score(0.5);
        $policy = new ConfidencePolicy(
            [],
            new MinimumScoreRule($minimumScore),
        );

        self::assertEquals($decision, $policy->decide($pairEvidence, new Score($score)));
    }

    /**
     * One case per rule, in the order of the matching strategy.
     *
     * @return iterable<string, array{PairEvidence, float, PairDecision}>
     */
    public static function pairs(): iterable
    {
        // 5. Otherwise the score decides.
        yield 'no GTIN, score above the minimum' => [
            self::evidence(GtinEvidence::unknown(), BrandEvidence::agree(), VariantEvidence::agree(), 0.6),
            0.5,
            PairDecision::suggestion('score above the minimum'),
        ];
        yield 'no GTIN, score below the minimum' => [
            self::evidence(GtinEvidence::unknown(), BrandEvidence::unknown(), VariantEvidence::unknown(), 0.2),
            0.49,
            PairDecision::nonMatch('score below the minimum'),
        ];
    }

    private static function evidence(
        GtinEvidence $gtin,
        BrandEvidence $brand,
        VariantEvidence $variant,
        float $titleSimilarity,
    ): PairEvidence {
        return new PairEvidence($gtin, $brand, $variant, new TitleEvidence($titleSimilarity));
    }
}
