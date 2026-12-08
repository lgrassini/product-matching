<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Integration\Matching\Infrastructure\Ingestion;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Domain\Decision\ReviewSnapshot;
use ProductMatching\Matching\Domain\Product\Brand;
use ProductMatching\Matching\Domain\Product\CategoryTags;
use ProductMatching\Matching\Domain\Product\Gtin;
use ProductMatching\Matching\Domain\Product\GtinClaim;
use ProductMatching\Matching\Domain\Product\GtinClaims;
use ProductMatching\Matching\Domain\Product\PrivateProduct;
use ProductMatching\Matching\Domain\Product\ProductIdentity;
use ProductMatching\Matching\Domain\Product\PublicProduct;
use ProductMatching\Matching\Domain\Product\TitleTokens;
use ProductMatching\Matching\Domain\Product\TrustLevel;
use ProductMatching\Matching\Domain\Product\Variant;
use ProductMatching\Matching\Infrastructure\Ingestion\AttributesParser;
use ProductMatching\Matching\Infrastructure\Ingestion\KeyMapping;
use ProductMatching\Matching\Infrastructure\Ingestion\ProductTranslator;
use ProductMatching\Matching\Infrastructure\Ingestion\Vocabulary;

final class ProductTranslatorTest extends TestCase
{
    public function testAPublicRowBecomesAPublicProduct(): void
    {
        // The real row of Merrell MOAB 3 Gore-Tex, size 47, in store 28349 (only the columns the translator reads).
        $row = [
            'StoreID' => '28349',
            'Code' => '165705',
            'SubCode' => '165705-45',
            'Title' => 'Merrell - MOAB 3 Gore-Tex',
            'SubTitle' => '47',
            'Attributes' => 'EAN_DEDUCTED=>00195021856962[|]MPN=>88%">[|]MPN_NORMALIZED=>88[|]#brand#=>Merrell[|]'
                . '#shipping_informed_date#=>2026-09-15[|]#crawl_date#=>2026-09-15 01:07:10[|]',
            'CategoryTags' => 'chaussures homme|randonn?e|merrell|',
            'Active' => '1',
        ];

        self::assertEquals(
            new PublicProduct(
                new ProductIdentity('28349', '165705', '165705-45'),
                new GtinClaims(new GtinClaim(new Gtin('00195021856962'), TrustLevel::Inferred, 'EAN_DEDUCTED')),
                new Brand('Merrell'),
                new TitleTokens('Merrell - MOAB 3 Gore-Tex'),
                new Variant('47'),
                new CategoryTags('chaussures homme|randonn?e|merrell|'),
                true,
            ),
            self::translator()->toPublicProduct($row),
        );
    }

    public function testAPublicRowGivesTheReviewSnapshotAsTheStoreWroteIt(): void
    {
        // The real row of Buff Polar Solid Black in store 28349 (only the columns the snapshot reads). PhotoURL holds
        // the photo's hash, URL, width, height and size; the reviewer needs the URL.
        $row = [
            'Title' => 'Buff - Polar Solid Black',
            'URL' => 'https://www.i-run.fr/accessoires/Bonnets-Gants_c1072/Buff_m180/Buff-Polar-Solid-Black_Buff_fiche_100100.html',
            'PhotoURL' => 'b95c15e58658e54b9d64fb44b21b785c=>https://photo.i-run.com/buff-polar-solid-black-accessoires-428906-1-z.jpg=>765=>518=>24631',
            'Price' => '10.0',
            'Currency' => 'eur',
        ];

        self::assertEquals(
            new ReviewSnapshot(
                'Buff - Polar Solid Black',
                'https://www.i-run.fr/accessoires/Bonnets-Gants_c1072/Buff_m180/Buff-Polar-Solid-Black_Buff_fiche_100100.html',
                'https://photo.i-run.com/buff-polar-solid-black-accessoires-428906-1-z.jpg',
                '10.0',
                'eur',
            ),
            self::translator()->toReviewSnapshot($row),
        );
    }

    public function testEveryGtinOfAProductWithAnEanFromRefIsDerivedFromRef(): void
    {
        // The real row of SELECT football shorts (private store 77210): its EAN is REF 25061000FY's digits padded with zeros.
        $row = [
            'StoreID' => '77210',
            'Code' => 'ec7cacf7',
            'SubCode' => '',
            'Title' => 'Short de football homme Island Bleu',
            'SubTitle' => '',
            'Attributes' => '#brand#=>SELECT[|]EAN=>00000025061000[|]EAN_FROM_REF=>25061000FY[|]REF=>25061000FY[|]'
                . '#shipping_informed_date#=>2026-10-16[|]#crawl_date#=>2026-10-16 04:54:22[|]#requests_no#=>1[|]',
            'CategoryTags' => "football|tenues d'entraînement|shorts|",
            'Active' => '1',
        ];

        self::assertEquals(
            new PrivateProduct(
                new ProductIdentity('77210', 'ec7cacf7', ''),
                new GtinClaims(new GtinClaim(new Gtin('00000025061000'), TrustLevel::DerivedFromRef, 'EAN')),
                new Brand('SELECT'),
                new TitleTokens('Short de football homme Island Bleu'),
                null,
                new CategoryTags("football|tenues d'entraînement|shorts|"),
                true,
            ),
            self::translator()->toPrivateProduct($row),
        );
    }

    public function testAnInactivePrivateRowGivesAnInactivePrivateProduct(): void
    {
        // The real row of On CloudRunner 3, size 40 (private store 77210): no longer sold, Active is 0.
        $row = [
            'StoreID' => '77210',
            'Code' => '7adcc285',
            'SubCode' => '',
            'Title' => 'Chaussures de running homme CloudRunner 3 Jaune et blanc',
            'SubTitle' => '40',
            'Attributes' => 'EAN=>07615537591216[|]REF=>0747512QJW40[|]#brand#=>ON RUNNING[|]'
                . '#shipping_informed_date#=>2026-10-15[|]#crawl_date#=>2026-10-15 19:19:59[|]',
            'CategoryTags' => 'bons plans toute la sélection|bons plans sports|bons plans running & trail|',
            'Active' => '0',
        ];

        self::assertFalse(self::translator()->toPrivateProduct($row)->active);
    }

    /**
     * @param array<string, string> $changes
     */
    #[DataProvider('badContent')]
    public function testBadContentIsDroppedAndTheProductIsKept(array $changes, PublicProduct $expected): void
    {
        self::assertEquals($expected, self::translator()->toPublicProduct([...self::merrellRow(), ...$changes]));
    }

    /**
     * Real bad values from the sample, each put on the Merrell row.
     *
     * @return iterable<string, array{array<string, string>, PublicProduct}>
     */
    public static function badContent(): iterable
    {
        $gtin = new GtinClaims(new GtinClaim(new Gtin('00195021856962'), TrustLevel::Inferred, 'EAN_DEDUCTED'));
        $brand = new Brand('Merrell');
        $variant = new Variant('47');

        // 51 public products carry this placeholder under EAN.
        yield 'placeholder GTIN' => [
            ['Attributes' => 'EAN=>00000000000000[|]#brand#=>Merrell[|]'],
            self::merrell(new GtinClaims(), $brand, $variant),
        ];
        yield 'brand with no letters or digits' => [
            ['Attributes' => 'EAN_DEDUCTED=>00195021856962[|]#brand#=>-[|]'],
            self::merrell($gtin, null, $variant),
        ];
        yield 'empty SubTitle' => [
            ['SubTitle' => ''],
            self::merrell($gtin, $brand, null),
        ];
        yield 'SubTitle with no letters or digits' => [
            ['SubTitle' => '| | |'],
            self::merrell($gtin, $brand, null),
        ];
        yield 'entry without a key separator' => [
            ['Attributes' => 'EAN_DEDUCTED=>00195021856962[|]Livraison offerte[|]#brand#=>Merrell[|]'],
            self::merrell($gtin, $brand, $variant),
        ];
    }

    /**
     * @param array<string, string> $changes
     */
    #[DataProvider('aliases')]
    public function testTheVocabularyRewritesKnownBrandAndVariantSpellings(array $changes, PublicProduct $expected): void
    {
        self::assertEquals($expected, self::translator()->toPublicProduct([...self::merrellRow(), ...$changes]));
    }

    /**
     * Real spellings from the sample, each put on the Merrell row. Private products spell the brand "HOKA ONE ONE";
     * about one public Hoka product in seven says only "Hoka". "Unique" and "Taille Unique" are public one-size spellings.
     *
     * @return iterable<string, array{array<string, string>, PublicProduct}>
     */
    public static function aliases(): iterable
    {
        $gtin = new GtinClaims(new GtinClaim(new Gtin('00195021856962'), TrustLevel::Inferred, 'EAN_DEDUCTED'));

        yield 'brand alias' => [
            ['Attributes' => 'EAN_DEDUCTED=>00195021856962[|]#brand#=>Hoka[|]'],
            self::merrell($gtin, new Brand('Hoka One One'), new Variant('47')),
        ];
        yield 'brand alias in another case' => [
            ['Attributes' => 'EAN_DEDUCTED=>00195021856962[|]#brand#=>HOKA[|]'],
            self::merrell($gtin, new Brand('Hoka One One'), new Variant('47')),
        ];
        yield 'variant alias' => [
            ['SubTitle' => 'Unique'],
            self::merrell($gtin, new Brand('Merrell'), new Variant('TU')),
        ];
        yield 'variant alias of several words' => [
            ['SubTitle' => 'Taille Unique'],
            self::merrell($gtin, new Brand('Merrell'), new Variant('TU')),
        ];
    }

    public function testARowWithoutAColumnTheTranslatorReadsIsRefused(): void
    {
        // A file whose header lacks Active would otherwise make every product inactive, silently.
        $row = self::merrellRow();
        unset($row['Active']);

        $this->expectException(\UnexpectedValueException::class);
        $this->expectExceptionMessage('Active');

        self::translator()->toPublicProduct($row);
    }

    public function testAReviewSnapshotWithoutAPhotoHasAnEmptyPhotoUrl(): void
    {
        // The Buff Polar row with its photo removed (made up): the reviewer gets no photo, not a broken one.
        $row = [
            'Title' => 'Buff - Polar Solid Black',
            'URL' => 'https://www.i-run.fr/accessoires/Bonnets-Gants_c1072/Buff_m180/Buff-Polar-Solid-Black_Buff_fiche_100100.html',
            'PhotoURL' => '',
            'Price' => '10.0',
            'Currency' => 'eur',
        ];

        self::assertSame('', self::translator()->toReviewSnapshot($row)->photoUrl);
    }

    public function testARowWithoutAColumnTheReviewSnapshotReadsIsRefused(): void
    {
        // A file whose header lacks URL would otherwise give every reviewer a match they cannot open.
        $row = ['Title' => 'Buff - Polar Solid Black', 'PhotoURL' => '', 'Price' => '10.0', 'Currency' => 'eur'];

        $this->expectException(\UnexpectedValueException::class);
        $this->expectExceptionMessage('A row has no URL column.');

        self::translator()->toReviewSnapshot($row);
    }

    /**
     * @return array<string, string>
     */
    private static function merrellRow(): array
    {
        return [
            'StoreID' => '28349',
            'Code' => '165705',
            'SubCode' => '165705-45',
            'Title' => 'Merrell - MOAB 3 Gore-Tex',
            'SubTitle' => '47',
            'Attributes' => 'EAN_DEDUCTED=>00195021856962[|]#brand#=>Merrell[|]',
            'CategoryTags' => 'chaussures homme|randonn?e|merrell|',
            'Active' => '1',
        ];
    }

    private static function merrell(GtinClaims $gtinClaims, ?Brand $brand, ?Variant $variant): PublicProduct
    {
        return new PublicProduct(
            new ProductIdentity('28349', '165705', '165705-45'),
            $gtinClaims,
            $brand,
            new TitleTokens('Merrell - MOAB 3 Gore-Tex'),
            $variant,
            new CategoryTags('chaussures homme|randonn?e|merrell|'),
            true,
        );
    }

    /**
     * Made-up mapping and vocabulary for this test; the full ones come from configuration.
     */
    private static function translator(): ProductTranslator
    {
        return new ProductTranslator(
            new AttributesParser(),
            new KeyMapping('#brand#', ['EAN' => TrustLevel::Explicit, 'EAN_DEDUCTED' => TrustLevel::Inferred], 'EAN_FROM_REF'),
            new Vocabulary(['Hoka' => 'Hoka One One'], ['Unique' => 'TU', 'Taille Unique' => 'TU']),
        );
    }
}
