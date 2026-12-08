<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Application\Matching;

use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Application\MatchPrivateProduct;
use ProductMatching\Matching\Domain\Candidate\CandidateLimit;
use ProductMatching\Matching\Domain\Candidate\CandidateSource;
use ProductMatching\Matching\Domain\Candidate\FrequentTokenCutoff;
use ProductMatching\Matching\Domain\Candidate\SameBrandAndTitleTokensPass;
use ProductMatching\Matching\Domain\Candidate\SameGtinPass;
use ProductMatching\Matching\Domain\Decision\AmbiguityGuard;
use ProductMatching\Matching\Domain\Decision\EquivalenceThreshold;
use ProductMatching\Matching\Domain\Decision\EquivalentOffers;
use ProductMatching\Matching\Domain\Decision\ConfidencePolicy;
use ProductMatching\Matching\Domain\Decision\ContradictionRule;
use ProductMatching\Matching\Domain\Decision\GtinConflictRule;
use ProductMatching\Matching\Domain\Decision\MinimumScoreRule;
use ProductMatching\Matching\Domain\Decision\MinimumTitleSimilarity;
use ProductMatching\Matching\Domain\Decision\MatchingMethod;
use ProductMatching\Matching\Domain\Decision\PairDecision;
use ProductMatching\Matching\Domain\Decision\PolicyVersion;
use ProductMatching\Matching\Domain\Decision\ReviewSnapshot;
use ProductMatching\Matching\Domain\Decision\ProductMatch;
use ProductMatching\Matching\Domain\Decision\Score;
use ProductMatching\Matching\Domain\Decision\SuggestionLimit;
use ProductMatching\Matching\Domain\Decision\SupportedGtinRule;
use ProductMatching\Matching\Domain\Decision\TrustedGtinRule;
use ProductMatching\Matching\Domain\Decision\WeightedScorer;
use ProductMatching\Matching\Domain\Evidence\BrandComparator;
use ProductMatching\Matching\Domain\Evidence\BrandEvidence;
use ProductMatching\Matching\Domain\Evidence\CategoryComparator;
use ProductMatching\Matching\Domain\Evidence\CategoryEvidence;
use ProductMatching\Matching\Domain\Evidence\GtinComparator;
use ProductMatching\Matching\Domain\Evidence\GtinEvidence;
use ProductMatching\Matching\Domain\Evidence\TitleComparator;
use ProductMatching\Matching\Domain\Evidence\TitleEvidence;
use ProductMatching\Matching\Domain\Evidence\VariantComparator;
use ProductMatching\Matching\Domain\Product\ProductIdentity;
use ProductMatching\Matching\Domain\Product\TrustLevel;
use ProductMatching\Matching\Infrastructure\RivalStore\InMemoryRivalStores;
use ProductMatching\Tests\Builder\ProductBuilder;
use ProductMatching\Tests\Builder\PublicCatalogue;
use ProductMatching\Tests\Double\FrozenClock;

final class MatchPrivateProductTest extends TestCase
{
    private const string NOW = '2026-12-08T10:00:00+00:00';

    public function testItConnectsSuggestsAndDropsNonMatchesAcrossRivalStoresWithTheirReasons(): void
    {
        // Real Buff products and EAN from store 28349. The private title and the product in store 28843 are made up.
        $private = ProductBuilder::aProduct()->withGtin('08428927369161')->withBrand('BUFF')->withTitle('Bonnet Buff Polar Solid Black')->buildPrivate();
        $catalogue = new PublicCatalogue();
        $catalogue->add(ProductBuilder::aProduct()->withIdentity('28349', '100072')->withGtin('08428927369161')->withBrand('Buff')->withTitle('Buff - Polar Solid Black')->buildPublic());
        $catalogue->add(ProductBuilder::aProduct()->withIdentity('28349', '100044')->withBrand('Buff')->withTitle('Buff - DryFlx R-Light Grey')->buildPublic());
        $catalogue->add(ProductBuilder::aProduct()->withIdentity('28843', 'buff-polar')->withBrand('Buff')->withTitle('Buff Polar Solid Black neck warmer')->buildPublic());

        $outcome = self::matchPrivateProduct($catalogue, ['store' => ['28349', '28843']])->match($private);

        // Polar: (4 × 1 + 2 × 1 + 3 × 4/5 + 1 × 0) / 10 = 0.84, and its trusted EAN agrees.
        self::assertDecided(
            [new ProductIdentity('28349', '100072', ''), PairDecision::connection('trusted GTIN agrees', MatchingMethod::DeterministicRule), 0.84],
            $outcome->connections(),
        );
        // No GTIN on the public side: (2 × 1 + 3 × 4/7 + 1 × 0) / 6 = 13/21. DryFlx, (2 + 3 × 1/9) / 6 ≈ 0.39, is a non-match and dropped.
        self::assertDecided(
            [new ProductIdentity('28843', 'buff-polar', ''), PairDecision::suggestion('score reaches the minimum', MatchingMethod::AutomatedDecision), 13 / 21],
            $outcome->suggestions(),
        );
    }

    public function testEachMatchCarriesThePassesThatFoundItAndItsEvidence(): void
    {
        // Real Buff Polar title and EAN from store 28349; the private title and the public EAN's key are made up.
        $private = ProductBuilder::aProduct()->withGtin('08428927369161')->withBrand('BUFF')->withTitle('Bonnet Buff Polar Solid Black')->buildPrivate();
        $catalogue = new PublicCatalogue();
        $catalogue->add(ProductBuilder::aProduct()->withIdentity('28349', '100072')->withGtin('08428927369161', TrustLevel::SourceDerived, 'GOOGLE_EAN')->withBrand('Buff')->withTitle('Buff - Polar Solid Black')->buildPublic());

        $connection = self::matchPrivateProduct($catalogue, ['store' => ['28349']])->match($private)->connections()[0];

        self::assertEquals(new CandidateSource('same GTIN', 'same brand and title tokens'), $connection->source);
        self::assertSame('GOOGLE_EAN', $connection->evidence->get(GtinEvidence::class)->publicClaim?->provenance);
    }

    public function testEachMatchIsStampedWithTheTimeFromTheClock(): void
    {
        // Buff Polar connects in store 28349 and is suggested in store 28843, as in the first test.
        $private = ProductBuilder::aProduct()->withGtin('08428927369161')->withBrand('BUFF')->withTitle('Bonnet Buff Polar Solid Black')->buildPrivate();
        $catalogue = new PublicCatalogue();
        $catalogue->add(ProductBuilder::aProduct()->withIdentity('28349', '100072')->withGtin('08428927369161')->withBrand('Buff')->withTitle('Buff - Polar Solid Black')->buildPublic());
        $catalogue->add(ProductBuilder::aProduct()->withIdentity('28843', 'buff-polar')->withBrand('Buff')->withTitle('Buff Polar Solid Black neck warmer')->buildPublic());

        $outcome = self::matchPrivateProduct($catalogue, ['store' => ['28349', '28843']])->match($private);

        self::assertEquals(new \DateTimeImmutable(self::NOW), $outcome->connections()[0]->matchedAt);
        self::assertEquals(new \DateTimeImmutable(self::NOW), $outcome->suggestions()[0]->matchedAt);
    }

    public function testEachMatchCarriesThePolicyVersionThatDecidedIt(): void
    {
        // Buff Polar connects in store 28349 and is suggested in store 28843, as in the first test.
        $private = ProductBuilder::aProduct()->withGtin('08428927369161')->withBrand('BUFF')->withTitle('Bonnet Buff Polar Solid Black')->buildPrivate();
        $catalogue = new PublicCatalogue();
        $catalogue->add(ProductBuilder::aProduct()->withIdentity('28349', '100072')->withGtin('08428927369161')->withBrand('Buff')->withTitle('Buff - Polar Solid Black')->buildPublic());
        $catalogue->add(ProductBuilder::aProduct()->withIdentity('28843', 'buff-polar')->withBrand('Buff')->withTitle('Buff Polar Solid Black neck warmer')->buildPublic());

        $outcome = self::matchPrivateProduct($catalogue, ['store' => ['28349', '28843']])->match($private);

        self::assertEquals(new PolicyVersion('2026-12-08.1'), $outcome->connections()[0]->policyVersion);
        self::assertEquals(new PolicyVersion('2026-12-08.1'), $outcome->suggestions()[0]->policyVersion);
    }

    public function testEachMatchCarriesTheReviewSnapshotOfItsPublicProduct(): void
    {
        // The real Buff Polar row of store 28349, with its title, URL, photo and price as written. The private title is made up.
        $private = ProductBuilder::aProduct()->withGtin('08428927369161')->withBrand('BUFF')->withTitle('Bonnet Buff Polar Solid Black')->buildPrivate();
        $snapshot = new ReviewSnapshot(
            'Buff - Polar Solid Black',
            'https://www.i-run.fr/accessoires/Bonnets-Gants_c1072/Buff_m180/Buff-Polar-Solid-Black_Buff_fiche_100100.html',
            'https://photo.i-run.com/buff-polar-solid-black-accessoires-428906-1-z.jpg',
            '10.0',
            'eur',
        );
        $catalogue = new PublicCatalogue();
        $catalogue->add(ProductBuilder::aProduct()->withIdentity('28349', '100072')->withGtin('08428927369161')->withBrand('Buff')->withTitle('Buff - Polar Solid Black')->buildPublic(), $snapshot);

        $connection = self::matchPrivateProduct($catalogue, ['store' => ['28349']])->match($private)->connections()[0];

        self::assertEquals($snapshot, $connection->reviewSnapshot);
    }

    public function testOnlyTheMatchesKeptAreReadFromTheReviewSnapshots(): void
    {
        // Polar connects in store 28349 and DryFlx is a non-match there (real titles and EAN). Store 28843 has six
        // made-up neck warmers: five tie at (2 + 3 × 4/7) / 6 = 13/21, and the sixth, with two more words, scores
        // (2 + 3 × 4/9) / 6 ≈ 0.56, so the suggestion limit of 5 drops it. Neither DryFlx nor the sixth has a review
        // snapshot: reading one would fail the run.
        $private = ProductBuilder::aProduct()->withGtin('08428927369161')->withBrand('BUFF')->withTitle('Bonnet Buff Polar Solid Black')->buildPrivate();
        $catalogue = new PublicCatalogue();
        $catalogue->add(ProductBuilder::aProduct()->withIdentity('28349', '100072')->withGtin('08428927369161')->withBrand('Buff')->withTitle('Buff - Polar Solid Black')->buildPublic());
        $catalogue->index->add(ProductBuilder::aProduct()->withIdentity('28349', '100044')->withBrand('Buff')->withTitle('Buff - DryFlx R-Light Grey')->buildPublic());
        foreach (['1', '2', '3', '4', '5'] as $number) {
            $catalogue->add(ProductBuilder::aProduct()->withIdentity('28843', 'buff-polar-' . $number)->withBrand('Buff')->withTitle('Buff Polar Solid Black neck warmer')->buildPublic());
        }
        $catalogue->index->add(ProductBuilder::aProduct()->withIdentity('28843', 'buff-polar-6')->withBrand('Buff')->withTitle('Buff Polar Solid Black neck warmer kids edition')->buildPublic());

        $outcome = self::matchPrivateProduct($catalogue, ['store' => ['28349', '28843']])->match($private);

        self::assertCount(1, $outcome->connections());
        self::assertCount(5, $outcome->suggestions());
    }

    public function testARivalStoreWithNoCandidatesIsReportedApartFromOneWithOnlyNonMatches(): void
    {
        // Buff DryFlx in store 28349 shares only "buff" with the made-up private title, so it is a non-match. Store 28843 has nothing.
        $private = ProductBuilder::aProduct()->withBrand('BUFF')->withTitle('Bonnet Buff Polar Solid Black')->buildPrivate();
        $catalogue = new PublicCatalogue();
        $catalogue->add(ProductBuilder::aProduct()->withIdentity('28349', '100044')->withBrand('Buff')->withTitle('Buff - DryFlx R-Light Grey')->buildPublic());

        $outcome = self::matchPrivateProduct($catalogue, ['store' => ['28349', '28843']])->match($private);

        self::assertSame(['28843'], $outcome->rivalStoresWithoutCandidates());
        self::assertSame(['28349'], $outcome->rivalStoresWithOnlyNonMatches());
    }

    public function testEquivalentOffersInOneRivalStoreAllBecomeConnections(): void
    {
        // The two real TYR latex cap listings of store 28843 share their explicit EAN and brand, and their titles are
        // near-identical, so the customer gets both prices. The private cap is made up: the private sample has no TYR.
        $private = ProductBuilder::aProduct()->withGtin('00036702211000')->withBrand('TYR')->withTitle('Bonnet de bain latex TYR blanc')->buildPrivate();
        $catalogue = new PublicCatalogue();
        $cap = ProductBuilder::aProduct()->withGtin('00036702211000')->withBrand('Tyr');
        $catalogue->add($cap->withIdentity('28843', '2895345')->withTitle('Bonnet de bain latex Tyr Blanc Tyr')->buildPublic());
        $catalogue->add($cap->withIdentity('28843', '2287988')->withTitle('Bonnet de Bain Tyr Solid Latex Blanc Tyr')->buildPublic());

        $outcome = self::matchPrivateProduct($catalogue, ['store' => ['28843']])->match($private);

        self::assertEquals(
            [
                [new ProductIdentity('28843', '2895345', ''), PairDecision::connection('trusted GTIN agrees', MatchingMethod::DeterministicRule)],
                [new ProductIdentity('28843', '2287988', ''), PairDecision::connection('trusted GTIN agrees', MatchingMethod::DeterministicRule)],
            ],
            array_map(
                static fn (ProductMatch $connection): array => [$connection->identity->publicIdentity, $connection->decision],
                $outcome->connections(),
            ),
        );
        self::assertSame([], $outcome->suggestions());
    }

    public function testEachPrivateStoreIsMatchedOnlyAgainstItsOwnRivalStores(): void
    {
        // Two customers share the public catalogue: private store 77210 follows store 28349, and the made-up private
        // store 90001 follows store 28843. Both sell Buff Polar (real EAN and titles in 28349, made up elsewhere).
        $catalogue = new PublicCatalogue();
        $catalogue->add(ProductBuilder::aProduct()->withIdentity('28349', '100072')->withGtin('08428927369161')->withBrand('Buff')->withTitle('Buff - Polar Solid Black')->buildPublic());
        $catalogue->add(ProductBuilder::aProduct()->withIdentity('28843', 'buff-polar')->withGtin('08428927369161')->withBrand('Buff')->withTitle('Buff Polar Solid Black')->buildPublic());
        $polar = ProductBuilder::aProduct()->withGtin('08428927369161')->withBrand('BUFF')->withTitle('Bonnet Buff Polar Solid Black');
        $matchPrivateProduct = self::matchPrivateProduct($catalogue, ['77210' => ['28349'], '90001' => ['28843']]);

        $first = $matchPrivateProduct->match($polar->withIdentity('77210', 'buff-polar')->buildPrivate());
        $second = $matchPrivateProduct->match($polar->withIdentity('90001', 'buff-polar')->buildPrivate());

        self::assertEquals([new ProductIdentity('28349', '100072', '')], array_map(static fn (ProductMatch $match): ProductIdentity => $match->identity->publicIdentity, $first->connections()));
        self::assertEquals([new ProductIdentity('28843', 'buff-polar', '')], array_map(static fn (ProductMatch $match): ProductIdentity => $match->identity->publicIdentity, $second->connections()));
    }

    public function testNoRivalStoresGivesAnEmptyOutcome(): void
    {
        // Buff Polar and its real EAN in store 28349 would connect, but the customer follows no rival store.
        $private = ProductBuilder::aProduct()->withGtin('08428927369161')->withBrand('BUFF')->withTitle('Bonnet Buff Polar Solid Black')->buildPrivate();
        $catalogue = new PublicCatalogue();
        $catalogue->add(ProductBuilder::aProduct()->withIdentity('28349', '100072')->withGtin('08428927369161')->withBrand('Buff')->withTitle('Buff - Polar Solid Black')->buildPublic());

        $outcome = self::matchPrivateProduct($catalogue, [])->match($private);

        self::assertSame([], $outcome->connections());
        self::assertSame([], $outcome->suggestions());
        self::assertSame([], $outcome->rivalStoresWithoutCandidates());
        self::assertSame([], $outcome->rivalStoresWithOnlyNonMatches());
    }

    /**
     * Scores are floats, so they are compared with a small delta.
     *
     * @param array{ProductIdentity, PairDecision, float} $expected
     * @param list<ProductMatch> $actual
     */
    private static function assertDecided(array $expected, array $actual): void
    {
        self::assertCount(1, $actual);
        self::assertEquals($expected[0], $actual[0]->identity->publicIdentity);
        self::assertEquals($expected[1], $actual[0]->decision);
        self::assertEqualsWithDelta($expected[2], $actual[0]->score->value, 0.0001);
    }

    /**
     * The rival stores each private store follows, e.g. ['store' => ['28349']]; the builder's private products are in "store".
     * Made-up configuration: K 10, frequent-token cutoff 1,000, equivalence threshold 0.8, weights GTIN 4, brand 2, title 3, category 1, minimum score 0.5,
     * minimum trust source-derived, minimum title similarity 0.5, suggestion limit 5, policy version 2026-12-08.1. The clock is frozen.
     */
    /**
     * @param array<int|string, list<string>> $rivalStores
     */
    private static function matchPrivateProduct(PublicCatalogue $catalogue, array $rivalStores): MatchPrivateProduct
    {
        $minimumScore = new Score(0.5);

        return new MatchPrivateProduct(
            [new SameGtinPass($catalogue->index, new CandidateLimit(10)), new SameBrandAndTitleTokensPass($catalogue->index, new CandidateLimit(10), new FrequentTokenCutoff(1000))],
            [new GtinComparator(), new BrandComparator(), new VariantComparator(), new TitleComparator(), new CategoryComparator()],
            new WeightedScorer([
                GtinEvidence::class => 4.0,
                BrandEvidence::class => 2.0,
                TitleEvidence::class => 3.0,
                CategoryEvidence::class => 1.0,
            ]),
            new ConfidencePolicy(
                [
                    new ContradictionRule(),
                    new GtinConflictRule($minimumScore),
                    new TrustedGtinRule(TrustLevel::SourceDerived),
                    new SupportedGtinRule(new MinimumTitleSimilarity(0.5)),
                ],
                new MinimumScoreRule($minimumScore),
            ),
            new AmbiguityGuard(new EquivalentOffers(new EquivalenceThreshold(0.8))),
            new SuggestionLimit(5),
            new FrozenClock(new \DateTimeImmutable(self::NOW)),
            new PolicyVersion('2026-12-08.1'),
            $catalogue->snapshots,
            new InMemoryRivalStores($rivalStores, []),
        );
    }
}
