<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Infrastructure\Ingestion;

/**
 * The rows of one run that could not become products, counted by reason. One instance per run, never shared.
 */
final class SetAsideRows
{
    /** @var array<string, int> */
    private array $counts = [];

    public function add(SetAsideReason $reason): void
    {
        $this->counts[$reason->name] = $this->count($reason) + 1;
    }

    public function count(SetAsideReason $reason): int
    {
        return $this->counts[$reason->name] ?? 0;
    }
}
