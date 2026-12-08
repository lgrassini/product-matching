<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Candidate;

/**
 * The public stores each customer follows, by private store, so one customer's matching never looks at another's
 * rival stores (port).
 */
interface RivalStores
{
    /**
     * @return list<string> the rival store IDs, none if the private store follows none
     */
    public function of(string $privateStoreId): array;
}
