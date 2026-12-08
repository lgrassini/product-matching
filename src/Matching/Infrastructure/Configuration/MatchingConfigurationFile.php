<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Infrastructure\Configuration;

use ProductMatching\Matching\Domain\Candidate\CandidateLimit;
use ProductMatching\Matching\Domain\Candidate\FrequentTokenCutoff;
use ProductMatching\Matching\Domain\Decision\EquivalenceThreshold;
use ProductMatching\Matching\Domain\Decision\MinimumTitleSimilarity;
use ProductMatching\Matching\Domain\Decision\PolicyVersion;
use ProductMatching\Matching\Domain\Decision\Score;
use ProductMatching\Matching\Domain\Decision\SuggestionLimit;
use ProductMatching\Matching\Domain\Evidence\Evidence;
use ProductMatching\Matching\Domain\Product\TrustLevel;

/**
 * Reads the thresholds and limits from the 'matching' section of the matching configuration file,
 * a PHP file returning an array. Each value becomes its value object, which validates it.
 */
final class MatchingConfigurationFile
{
    public static function load(string $path): MatchingConfiguration
    {
        $configuration = require $path;
        if (!is_array($configuration) || !is_array($configuration['matching'] ?? null)) {
            throw new \UnexpectedValueException(sprintf('%s has no matching section.', $path));
        }

        $section = $configuration['matching'];

        return new MatchingConfiguration(
            new CandidateLimit(self::int($path, $section, 'candidate_limit')),
            new FrequentTokenCutoff(self::int($path, $section, 'frequent_token_cutoff')),
            self::weights($path, $section),
            new Score(self::float($path, $section, 'minimum_score')),
            self::trust($path, $section),
            new MinimumTitleSimilarity(self::float($path, $section, 'minimum_title_similarity')),
            new EquivalenceThreshold(self::float($path, $section, 'equivalence_threshold')),
            new SuggestionLimit(self::int($path, $section, 'suggestion_limit')),
            new PolicyVersion(self::string($path, $section, 'policy_version')),
        );
    }

    /**
     * @param array<mixed> $section
     */
    private static function int(string $path, array $section, string $key): int
    {
        return is_int($section[$key] ?? null)
            ? $section[$key]
            : throw new \UnexpectedValueException(sprintf('%s: %s must be a whole number.', $path, $key));
    }

    /**
     * @param array<mixed> $section
     */
    private static function float(string $path, array $section, string $key): float
    {
        $value = $section[$key] ?? null;

        return is_int($value) || is_float($value)
            ? (float) $value
            : throw new \UnexpectedValueException(sprintf('%s: %s must be a number.', $path, $key));
    }

    /**
     * @param array<mixed> $section
     */
    private static function string(string $path, array $section, string $key): string
    {
        return is_string($section[$key] ?? null)
            ? $section[$key]
            : throw new \UnexpectedValueException(sprintf('%s: %s must be text.', $path, $key));
    }

    /**
     * @param array<mixed> $section
     */
    private static function trust(string $path, array $section): TrustLevel
    {
        return match ($section['minimum_trust'] ?? null) {
            'explicit' => TrustLevel::Explicit,
            'source-derived' => TrustLevel::SourceDerived,
            'inferred' => TrustLevel::Inferred,
            default => throw new \UnexpectedValueException(sprintf('%s: unknown minimum_trust.', $path)),
        };
    }

    /**
     * @param array<mixed> $section
     *
     * @return array<class-string<Evidence>, float>
     */
    private static function weights(string $path, array $section): array
    {
        if (!is_array($section['weights'] ?? null)) {
            throw new \UnexpectedValueException(sprintf('%s: weights must be a list of evidence kinds.', $path));
        }

        $weights = [];
        foreach ($section['weights'] as $kind => $weight) {
            if (!is_string($kind) || !is_subclass_of($kind, Evidence::class)) {
                throw new \UnexpectedValueException(sprintf('%s: %s is not an evidence kind.', $path, $kind));
            }
            $weights[$kind] = self::float($path, $section['weights'], $kind);
        }

        return $weights;
    }
}
