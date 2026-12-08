<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Infrastructure\Ingestion;

use ProductMatching\Matching\Domain\Product\TrustLevel;

/**
 * What each attribute key means to the translator: the brand key, and the trust level of each GTIN key.
 * Unknown keys are ignored. Configuration, so a new source key needs no code change.
 */
final readonly class KeyMapping
{
    /**
     * @param array<string, TrustLevel> $gtinTrustByKey
     */
    public function __construct(
        public string $brandKey,
        public array $gtinTrustByKey,
    ) {
    }
}
