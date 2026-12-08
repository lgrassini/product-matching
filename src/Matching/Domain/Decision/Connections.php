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
            $product = $connection->publicProduct;
            $store = $product->identity->storeId;
            foreach ($connectedPerStore[$store] ?? [] as $connected) {
                if (!$equivalentOffers->areEquivalent($connected, $product)) {
                    throw AmbiguousConnections::inStore($store);
                }
            }
            $connectedPerStore[$store][] = $product;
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
