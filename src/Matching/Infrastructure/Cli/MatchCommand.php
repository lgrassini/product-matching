<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Infrastructure\Cli;

use ProductMatching\Matching\Application\MatchPrivateProduct;
use ProductMatching\Matching\Domain\Candidate\CandidateEligibility;
use ProductMatching\Matching\Domain\Candidate\PublicProductPlausibility;
use ProductMatching\Matching\Domain\Candidate\RivalStores;
use ProductMatching\Matching\Domain\Candidate\SameBrandAndTitleTokensPass;
use ProductMatching\Matching\Domain\Candidate\SameGtinPass;
use ProductMatching\Matching\Domain\Decision\AmbiguityGuard;
use ProductMatching\Matching\Domain\Decision\ConfidencePolicy;
use ProductMatching\Matching\Domain\Decision\ContradictionRule;
use ProductMatching\Matching\Domain\Decision\EquivalentOffers;
use ProductMatching\Matching\Domain\Decision\GtinConflictRule;
use ProductMatching\Matching\Domain\Decision\MinimumScoreRule;
use ProductMatching\Matching\Domain\Decision\SupportedGtinRule;
use ProductMatching\Matching\Domain\Decision\TrustedGtinRule;
use ProductMatching\Matching\Domain\Decision\WeightedScorer;
use ProductMatching\Matching\Domain\Evidence\BrandComparator;
use ProductMatching\Matching\Domain\Evidence\CategoryComparator;
use ProductMatching\Matching\Domain\Evidence\GtinComparator;
use ProductMatching\Matching\Domain\Evidence\TitleComparator;
use ProductMatching\Matching\Domain\Evidence\VariantComparator;
use ProductMatching\Matching\Domain\Product\MatchingEligibility;
use ProductMatching\Matching\Infrastructure\Clock\SystemClock;
use ProductMatching\Matching\Infrastructure\Configuration\MatchingConfiguration;
use ProductMatching\Matching\Infrastructure\Configuration\MatchingConfigurationFile;
use ProductMatching\Matching\Infrastructure\Index\InMemoryProductIndex;
use ProductMatching\Matching\Infrastructure\Ingestion\AttributesParser;
use ProductMatching\Matching\Infrastructure\Ingestion\CsvFileReader;
use ProductMatching\Matching\Infrastructure\Ingestion\KeyMappingFile;
use ProductMatching\Matching\Infrastructure\Ingestion\ProductFileReader;
use ProductMatching\Matching\Infrastructure\Ingestion\ProductTranslator;
use ProductMatching\Matching\Infrastructure\Ingestion\SetAsideReason;
use ProductMatching\Matching\Infrastructure\Ingestion\SetAsideRows;
use ProductMatching\Matching\Infrastructure\Ingestion\VocabularyFile;
use ProductMatching\Matching\Infrastructure\Review\CsvReviewSnapshots;
use ProductMatching\Matching\Infrastructure\RivalStore\RivalStoresFile;

/**
 * bin/match: matches each active private product against the public file and writes one JSON line per private
 * product to standard output, and a summary to standard error (D-020). The public file is streamed once: only
 * its plausible products are indexed, each with the offset of its row for the review snapshot (D-008, D-018).
 */
final readonly class MatchCommand
{
    public function __construct(
        private string $ingestionConfiguration,
        private string $matchingConfiguration,
    ) {
    }

    /**
     * @param resource $output
     * @param resource $errors
     */
    public function run(string $privateFile, string $publicFile, $output, $errors): int
    {
        $startedAt = hrtime(true);
        $translator = new ProductTranslator(
            new AttributesParser(),
            KeyMappingFile::load($this->ingestionConfiguration),
            VocabularyFile::load($this->ingestionConfiguration),
        );
        $setAsideRows = new SetAsideRows();

        // A first read of the private file, to know which public products are worth keeping. Its set-aside rows are
        // counted by the second read.
        $plausibility = PublicProductPlausibility::of(
            self::productFile($privateFile, $translator, new SetAsideRows())->eligiblePrivateProducts(),
        );

        $publicCsv = new CsvFileReader($publicFile, $setAsideRows);
        $index = new InMemoryProductIndex();
        $snapshots = new CsvReviewSnapshots(new CsvFileReader($publicFile, new SetAsideRows()), $translator);
        $publicStores = [];
        $indexed = 0;
        foreach (new ProductFileReader($publicCsv, $translator, $setAsideRows, new CandidateEligibility(), new MatchingEligibility())->eligiblePublicProducts() as $offset => $product) {
            $publicStores[$product->identity->storeId] = true;
            if ($plausibility->isSatisfiedBy($product)) {
                $index->add($product);
                $snapshots->add($product->identity, $offset);
                ++$indexed;
            }
        }

        $configuration = MatchingConfigurationFile::load($this->matchingConfiguration);
        $matchPrivateProduct = self::matchPrivateProduct(
            $configuration,
            $index,
            $snapshots,
            RivalStoresFile::load($this->matchingConfiguration, array_map(strval(...), array_keys($publicStores))),
        );

        $products = 0;
        $candidates = 0;
        foreach (self::productFile($privateFile, $translator, $setAsideRows)->eligiblePrivateProducts() as $product) {
            $outcome = $matchPrivateProduct->match($product);
            fwrite($output, OutcomeJsonLine::of($outcome));
            ++$products;
            $candidates += $outcome->decidedCandidateCount();
        }

        $setAside = array_sum(array_map($setAsideRows->count(...), SetAsideReason::cases()));
        fwrite($errors, sprintf(
            "private products matched: %d\npublic products indexed: %d\nrows set aside: %d\ncandidates decided: %d\ncandidates per product: %.2f\ntime: %.1f s\npeak memory: %.1f MB\n",
            $products,
            $indexed,
            $setAside,
            $candidates,
            $products === 0 ? 0.0 : $candidates / $products,
            (hrtime(true) - $startedAt) / 1e9,
            memory_get_peak_usage() / 1024 / 1024,
        ));

        return 0;
    }

    private static function productFile(string $path, ProductTranslator $translator, SetAsideRows $setAsideRows): ProductFileReader
    {
        return new ProductFileReader(new CsvFileReader($path, $setAsideRows), $translator, $setAsideRows, new CandidateEligibility(), new MatchingEligibility());
    }

    private static function matchPrivateProduct(
        MatchingConfiguration $configuration,
        InMemoryProductIndex $index,
        CsvReviewSnapshots $snapshots,
        RivalStores $rivalStores,
    ): MatchPrivateProduct {
        return new MatchPrivateProduct(
            [
                new SameGtinPass($index, $configuration->candidateLimit),
                new SameBrandAndTitleTokensPass($index, $configuration->candidateLimit, $configuration->frequentTokenCutoff),
            ],
            [new GtinComparator(), new BrandComparator(), new VariantComparator(), new TitleComparator(), new CategoryComparator()],
            new WeightedScorer($configuration->weights),
            new ConfidencePolicy(
                [
                    new ContradictionRule(),
                    new GtinConflictRule($configuration->minimumScore),
                    new TrustedGtinRule($configuration->minimumTrust),
                    new SupportedGtinRule($configuration->minimumTitleSimilarity),
                ],
                new MinimumScoreRule($configuration->minimumScore),
            ),
            new AmbiguityGuard(new EquivalentOffers($configuration->equivalenceThreshold)),
            $configuration->suggestionLimit,
            new SystemClock(),
            $configuration->policyVersion,
            $snapshots,
            $rivalStores,
        );
    }
}
