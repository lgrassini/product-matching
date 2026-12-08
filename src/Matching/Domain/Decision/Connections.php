<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Decision;

/**
 * The connections of one private product from one matching run. Several in one rival store must all be equivalent
 * offers of each other (D-012). The ambiguity guard demotes the others first, so any other second connection here
 * is a broken invariant.
 */
final readonly class Connections
{
    /** @var list<DecidedCandidate> */
    private array $connections;

    public function __construct(EquivalentOffers $equivalentOffers, DecidedCandidate ...$connections)
    {
        $connectedPerStore = [];
        foreach ($connections as $connection) {
            $connectedPerStore[$connection->publicProduct->identity->storeId][] = $connection->publicProduct;
        }

        foreach ($connectedPerStore as $store => $connected) {
            if (!$equivalentOffers->areAllEquivalent(...$connected)) {
                throw AmbiguousConnections::inStore((string) $store);
            }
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
