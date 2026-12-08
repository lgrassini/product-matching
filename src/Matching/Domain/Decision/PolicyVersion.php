<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Decision;

/**
 * Identifies the rules, thresholds and translator that produced a decision, so an old decision stays explainable
 * after they change. Injected configuration.
 */
final readonly class PolicyVersion
{
    public function __construct(
        public string $value,
    ) {
    }
}
