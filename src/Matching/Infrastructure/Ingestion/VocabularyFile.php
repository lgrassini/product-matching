<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Infrastructure\Ingestion;

/**
 * Reads the vocabulary from the ingestion configuration file, a PHP file returning an array.
 */
final class VocabularyFile
{
    public static function load(string $path): Vocabulary
    {
        $configuration = require $path;
        if (!is_array($configuration) || !is_array($configuration['vocabulary'] ?? null)) {
            throw new \UnexpectedValueException(sprintf('%s has no vocabulary section.', $path));
        }

        $section = $configuration['vocabulary'];

        return new Vocabulary(
            self::aliases($section['brand_aliases'] ?? null, $path),
            self::aliases($section['variant_aliases'] ?? null, $path),
        );
    }

    /**
     * @return array<string, string>
     */
    private static function aliases(mixed $aliases, string $path): array
    {
        if (!is_array($aliases)) {
            throw new \UnexpectedValueException(sprintf('%s needs brand_aliases and variant_aliases lists.', $path));
        }

        $spellings = [];
        foreach ($aliases as $alias => $spelling) {
            if (!is_string($spelling)) {
                throw new \UnexpectedValueException(sprintf('%s: the alias %s needs a spelling.', $path, $alias));
            }
            $spellings[(string) $alias] = $spelling;
        }

        return $spellings;
    }
}
