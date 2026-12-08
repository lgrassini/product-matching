<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Integration\Matching\Infrastructure\Configuration;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Domain\Candidate\CandidateLimit;
use ProductMatching\Matching\Domain\Candidate\FrequentTokenCutoff;
use ProductMatching\Matching\Domain\Decision\EquivalenceThreshold;
use ProductMatching\Matching\Domain\Decision\MinimumTitleSimilarity;
use ProductMatching\Matching\Domain\Decision\PolicyVersion;
use ProductMatching\Matching\Domain\Decision\Score;
use ProductMatching\Matching\Domain\Decision\SuggestionLimit;
use ProductMatching\Matching\Domain\Evidence\BrandEvidence;
use ProductMatching\Matching\Domain\Evidence\CategoryEvidence;
use ProductMatching\Matching\Domain\Evidence\GtinEvidence;
use ProductMatching\Matching\Domain\Evidence\TitleEvidence;
use ProductMatching\Matching\Domain\Product\Gtin;
use ProductMatching\Matching\Domain\Product\TrustLevel;
use ProductMatching\Matching\Infrastructure\Configuration\MatchingConfiguration;
use ProductMatching\Matching\Infrastructure\Configuration\MatchingConfigurationFile;

final class MatchingConfigurationFileTest extends TestCase
{
    private string $file;

    protected function setUp(): void
    {
        $this->file = (string) tempnam(sys_get_temp_dir(), 'matching');
    }

    protected function tearDown(): void
    {
        unlink($this->file);
    }

    public function testTheShippedConfigurationGivesEveryThresholdAndLimit(): void
    {
        // The hand-set values of the matching strategy: the equivalence threshold comes from D-012, the minimum trust
        // from the strategy's default, the rest are the values the tests use, to be checked on the sample run.
        self::assertEquals(
            new MatchingConfiguration(
                new CandidateLimit(10),
                new FrequentTokenCutoff(1000),
                [GtinEvidence::class => 4.0, BrandEvidence::class => 2.0, TitleEvidence::class => 3.0, CategoryEvidence::class => 1.0],
                new Score(0.5),
                TrustLevel::SourceDerived,
                new MinimumTitleSimilarity(0.5),
                new EquivalenceThreshold(0.8),
                new SuggestionLimit(5),
                new PolicyVersion('2026-12-08.1'),
            ),
            MatchingConfigurationFile::load(__DIR__ . '/../../../../../config/matching.php'),
        );
    }

    #[DataProvider('malformedConfigurations')]
    public function testAMalformedMatchingConfigurationIsRefusedAtLoad(mixed $configuration, string $mistake): void
    {
        // Otherwise a typo in the configuration file would surface as a PHP error in the middle of a run.
        file_put_contents($this->file, '<?php return ' . var_export($configuration, true) . ';');

        $this->expectException(\UnexpectedValueException::class);
        $this->expectExceptionMessage($mistake);

        MatchingConfigurationFile::load($this->file);
    }

    /**
     * Made-up mistakes in a configuration file.
     *
     * @return iterable<string, array{mixed, string}>
     */
    public static function malformedConfigurations(): iterable
    {
        $matching = [
            'candidate_limit' => 10,
            'frequent_token_cutoff' => 1000,
            'weights' => [GtinEvidence::class => 4.0],
            'minimum_score' => 0.5,
            'minimum_trust' => 'source-derived',
            'minimum_title_similarity' => 0.5,
            'equivalence_threshold' => 0.8,
            'suggestion_limit' => 5,
            'policy_version' => '2026-12-08.1',
        ];

        yield 'not an array' => [42, 'has no matching section'];
        yield 'no matching section' => [['rival_stores' => []], 'has no matching section'];
        yield 'no candidate limit' => [['matching' => [...$matching, 'candidate_limit' => null]], 'candidate_limit must be a whole number'];
        yield 'a cutoff with decimals' => [['matching' => [...$matching, 'frequent_token_cutoff' => 1000.5]], 'frequent_token_cutoff must be a whole number'];
        yield 'a minimum score as text' => [['matching' => [...$matching, 'minimum_score' => '0.5']], 'minimum_score must be a number'];
        yield 'no weights' => [['matching' => [...$matching, 'weights' => null]], 'weights must be a list of evidence kinds'];
        yield 'a weight for something that is not evidence' => [['matching' => [...$matching, 'weights' => [Gtin::class => 4.0]]], 'is not an evidence kind'];
        yield 'a weight as text' => [['matching' => [...$matching, 'weights' => [GtinEvidence::class => 'high']]], 'must be a number'];
        yield 'an unknown minimum trust' => [['matching' => [...$matching, 'minimum_trust' => 'trusted']], 'unknown trust level for minimum_trust'];
        yield 'derived from REF as the minimum trust' => [['matching' => [...$matching, 'minimum_trust' => 'derived-from-ref']], 'unknown trust level for minimum_trust'];
        yield 'no policy version' => [['matching' => [...$matching, 'policy_version' => 1]], 'policy_version must be text'];
    }
}
