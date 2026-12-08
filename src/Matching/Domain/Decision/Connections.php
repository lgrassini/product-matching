<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Decision;

/**
 * The connections of one private product from one matching run: at most one per rival store.
 * The ambiguity guard demotes the others first, so a second one here is a broken invariant.
 */
final readonly class Connections
{
    /** @var list<DecidedCandidate> */
    private array $connections;

    public function __construct(DecidedCandidate ...$connections)
    {
        $stores = [];
        foreach ($connections as $connection) {
            $store = $connection->publicProduct->identity->storeId;
            if (isset($stores[$store])) {
                throw AmbiguousConnections::inStore($store);
            }
            $stores[$store] = true;
        }

        $this->connections = array_values($connections);
    }

    /**
     * @return list<DecidedCandidate>
     */
    public function toList(): array
    {
        return $this->connections;
    }
}
