<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Unit\Matching\Domain\Decision;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Domain\Decision\ConfidencePolicy;
use ProductMatching\Matching\Domain\Decision\ContradictionRule;
use ProductMatching\Matching\Domain\Decision\GtinConflictRule;
use ProductMatching\Matching\Domain\Decision\MinimumScoreRule;
use ProductMatching\Matching\Domain\Decision\MinimumTitleSimilarity;
use ProductMatching\Matching\Domain\Decision\MatchingMethod;
use ProductMatching\Matching\Domain\Decision\PairDecision;
use ProductMatching\Matching\Domain\Decision\Score;
use ProductMatching\Matching\Domain\Decision\SupportedGtinRule;
use ProductMatching\Matching\Domain\Decision\TrustedGtinRule;
use ProductMatching\Matching\Domain\Evidence\BrandEvidence;
use ProductMatching\Matching\Domain\Evidence\GtinEvidence;
use ProductMatching\Matching\Domain\Evidence\PairEvidence;
use ProductMatching\Matching\Domain\Evidence\TitleEvidence;
use ProductMatching\Matching\Domain\Evidence\VariantEvidence;
use ProductMatching\Matching\Domain\Product\TrustLevel;
use ProductMatching\Tests\Builder\GtinAgreement;

final class ConfidencePolicyTest extends TestCase
{
    #[DataProvider('pairs')]
    public function testTheFirstRuleThatAppliesDecidesWithItsReason(
        PairEvidence $pairEvidence,
        float $score,
        PairDecision $decision,
    ): void {
        // Made-up configuration: minimum score 0.5, minimum trust source-derived, minimum title similarity 0.5.
        $minimumScore = new Score(0.5);
        $policy = new ConfidencePolicy(
            [
                new ContradictionRule(),
                new GtinConflictRule($minimumScore),
                new TrustedGtinRule(TrustLevel::SourceDerived),
                new SupportedGtinRule(new MinimumTitleSimilarity(0.5)),
            ],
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
        // 1. A hard contradiction wins over everything, even an explicit GTIN.
        yield 'brand conflict' => [
            self::evidence(GtinAgreement::at(TrustLevel::Explicit), BrandEvidence::conflict(), VariantEvidence::agree(), 0.9),
            0.9,
            PairDecision::nonMatch('brand conflict', MatchingMethod::DeterministicRule),
        ];
        // Merrell MOAB 3 GTX: size 47 against 41.5, sharing an inferred EAN in store 28349.
        yield 'variant conflict' => [
            self::evidence(GtinAgreement::at(TrustLevel::Inferred), BrandEvidence::agree(), VariantEvidence::conflict(), 0.9),
            0.9,
            PairDecision::nonMatch('variant conflict', MatchingMethod::DeterministicRule),
        ];

        // 2. A GTIN conflict is a doubt, never a connection.
        yield 'GTIN conflict, score above the minimum' => [
            self::evidence(GtinEvidence::conflict(), BrandEvidence::agree(), VariantEvidence::agree(), 0.9),
            0.6,
            PairDecision::suggestion('GTIN conflict, score reaches the minimum', MatchingMethod::AutomatedDecision),
        ];
        yield 'GTIN conflict, score below the minimum' => [
            self::evidence(GtinEvidence::conflict(), BrandEvidence::unknown(), VariantEvidence::unknown(), 0.1),
            0.4,
            PairDecision::nonMatch('GTIN conflict, score below the minimum', MatchingMethod::AutomatedDecision),
        ];

        // 3. A trusted GTIN connects.
        yield 'explicit GTIN' => [
            self::evidence(GtinAgreement::at(TrustLevel::Explicit), BrandEvidence::unknown(), VariantEvidence::unknown(), 0.2),
            0.7,
            PairDecision::connection('trusted GTIN agrees', MatchingMethod::DeterministicRule),
        ];
        yield 'source-derived GTIN, the minimum trust' => [
            self::evidence(GtinAgreement::at(TrustLevel::SourceDerived), BrandEvidence::unknown(), VariantEvidence::unknown(), 0.2),
            0.7,
            PairDecision::connection('trusted GTIN agrees', MatchingMethod::DeterministicRule),
        ];

        // 4. A less trusted GTIN connects only with the brand and a similar title.
        yield 'inferred GTIN, brand and similar title' => [
            self::evidence(GtinAgreement::at(TrustLevel::Inferred), BrandEvidence::agree(), VariantEvidence::unknown(), 0.5),
            0.8,
            PairDecision::connection('less trusted GTIN agrees, with the brand and a similar title', MatchingMethod::DeterministicRule),
        ];
        yield 'inferred GTIN, unknown brand' => [
            self::evidence(GtinAgreement::at(TrustLevel::Inferred), BrandEvidence::unknown(), VariantEvidence::unknown(), 0.9),
            0.8,
            PairDecision::suggestion('score reaches the minimum', MatchingMethod::AutomatedDecision),
        ];
        yield 'inferred GTIN, dissimilar title' => [
            self::evidence(GtinAgreement::at(TrustLevel::Inferred), BrandEvidence::agree(), VariantEvidence::unknown(), 0.4),
            0.7,
            PairDecision::suggestion('score reaches the minimum', MatchingMethod::AutomatedDecision),
        ];
        yield 'GTIN derived from REF never connects' => [
            self::evidence(GtinAgreement::at(TrustLevel::DerivedFromRef), BrandEvidence::agree(), VariantEvidence::agree(), 1.0),
            0.9,
            PairDecision::suggestion('score reaches the minimum', MatchingMethod::AutomatedDecision),
        ];

        // 5. Otherwise the score decides.
        yield 'no GTIN, score at the minimum' => [
            self::evidence(GtinEvidence::unknown(), BrandEvidence::agree(), VariantEvidence::agree(), 0.6),
            0.5,
            PairDecision::suggestion('score reaches the minimum', MatchingMethod::AutomatedDecision),
        ];
        yield 'no GTIN, score below the minimum' => [
            self::evidence(GtinEvidence::unknown(), BrandEvidence::unknown(), VariantEvidence::unknown(), 0.2),
            0.49,
            PairDecision::nonMatch('score below the minimum', MatchingMethod::AutomatedDecision),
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
