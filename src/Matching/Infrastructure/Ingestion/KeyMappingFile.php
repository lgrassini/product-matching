<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Infrastructure\Ingestion;

use ProductMatching\Matching\Infrastructure\Configuration\TrustLevelName;

/**
 * Reads the key mapping from the ingestion configuration file, a PHP file returning an array.
 */
final class KeyMappingFile
{
    public static function load(string $path): KeyMapping
    {
        $configuration = require $path;
        if (!is_array($configuration) || !is_array($configuration['key_mapping'] ?? null)) {
            throw new \UnexpectedValueException(sprintf('%s has no key_mapping section.', $path));
        }

        $section = $configuration['key_mapping'];
        $brandKey = $section['brand_key'] ?? null;
        $trustByKey = $section['gtin_trust_by_key'] ?? null;
        $derivedFromRefMarker = $section['derived_from_ref_marker'] ?? null;
        if (!is_string($brandKey) || !is_array($trustByKey) || !is_string($derivedFromRefMarker)) {
            throw new \UnexpectedValueException(sprintf(
                '%s needs a brand_key, a gtin_trust_by_key list and a derived_from_ref_marker.',
                $path,
            ));
        }

        $gtinTrustByKey = [];
        foreach ($trustByKey as $key => $trust) {
            $gtinTrustByKey[(string) $key] = TrustLevelName::parse($trust, $path, (string) $key);
        }

        return new KeyMapping($brandKey, $gtinTrustByKey, $derivedFromRefMarker);
    }
}
